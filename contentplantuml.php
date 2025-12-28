<?php
/**
 * @version    1.0.1
 * @package    contentplantuml (plugin)
 * @author     Mattes H. mattes_h@gmx.net
 * @copyright  Copyright (c) 2022 Mattes H.
 * @license    GNU/GPL license: https://www.gnu.org/copyleft/gpl.html
 */

//kill direct access
defined('_JEXEC') || die;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Factory;
use Joomla\CMS\Log\Log;

// according to https://plantuml.com/de/code-php
function encodep($text) {
    $text = (string)$text;
	 // $data = strip_tags($text);
     $data = mb_convert_encoding($text, "UTF-8", mb_detect_encoding($text));
     $compressed = gzdeflate($data, 9);
     return encode64($compressed);
}

function encode6bit($b) {
     if ($b < 10) {
          return chr(48 + $b);
     }
     $b -= 10;
     if ($b < 26) {
          return chr(65 + $b);
     }
     $b -= 26;
     if ($b < 26) {
          return chr(97 + $b);
     }
     $b -= 26;
     if ($b == 0) {
          return '-';
     }
     if ($b == 1) {
          return '_';
     }
     return '?';
}

function append3bytes($b1, $b2, $b3) {
     $c1 = $b1 >> 2;
     $c2 = (($b1 & 0x3) << 4) | ($b2 >> 4);
     $c3 = (($b2 & 0xF) << 2) | ($b3 >> 6);
     $c4 = $b3 & 0x3F;
     $r = "";
     $r .= encode6bit($c1 & 0x3F);
     $r .= encode6bit($c2 & 0x3F);
     $r .= encode6bit($c3 & 0x3F);
     $r .= encode6bit($c4 & 0x3F);
     return $r;
}

function encode64($c) {
     $str = "";
     $len = strlen($c);
     for ($i = 0; $i < $len; $i+=3) {
            if ($i+2==$len) {
                  $str .= append3bytes(ord(substr($c, $i, 1)), ord(substr($c, $i+1, 1)), 0);
            } else if ($i+1==$len) {
                  $str .= append3bytes(ord(substr($c, $i, 1)), 0, 0);
            } else {
                  $str .= append3bytes(ord(substr($c, $i, 1)), ord(substr($c, $i+1, 1)),
                      ord(substr($c, $i+2, 1)));
            }
     }
     return $str;
}
// end

class PlgContentContentPlantUml extends CMSPlugin
{
    public static function getSubscribedEvents(): array
    {
        return [
            'onContentPrepare' => 'onContentPrepare',
        ];
    }

    public function onContentPrepare($context, &$article, &$params, $page = 0)
    {
		$article_text = $article->text ?? ' '; // empty string is not allowed in preg_match()
		$tinymce_on = false;
        $matches = [];
		if(preg_match('/<p>\s*{plantuml/', $article_text, $matches)) {
			// echo "Found TineMCE";
			$tinymce_on = true;
			preg_match_all('/<p>\s*{plantuml.*?\/plantuml}<\/p>/s', $article_text, $matches);
		} else {
			preg_match_all('/{plantuml.*?\/plantuml}/s', $article_text, $matches);
		}
		$plantumlInstalled = $this->params->get('use_local_plantuml_generator', 0);		
		$plantumlPrg = 'plantuml'; // assumed to be in PATH not as parameter to avoid security issues
		Log::add('PlantUML plugin: ' . ($plantumlInstalled ? 'Using local generator' : 'Using online service'), Log::INFO);
		$cnt = 0;
        //for each match
        foreach ($matches[0] as $orig_value) {
			$cnt++;
			$value = $orig_value;
			// test for TintyMCE and remove bad formatting
			if($tinymce_on) {
				// if(file_exists(JPATH_SITE.'/tmp/before')) {
					// unlink(JPATH_SITE.'/tmp/before');
					// unlink(JPATH_SITE.'/tmp/after');
				// }
				// file_put_contents(JPATH_SITE.'/tmp/before', $value);
				$value = preg_replace('/ /', ' ', $value);
				$value = preg_replace('/<br \/>/', "\r\n", $value);
				$value = preg_replace('/<\/p>/', "\r\n", $value);
				$value = preg_replace('/<[^>]*>/', '', $value);
				$value = html_entity_decode($value);
				// file_put_contents(JPATH_SITE.'/tmp/after', $value);
			}
            //find the body
            $tagMatch = [];
            preg_match('/(?<={plantuml)(.*?})(.*?)(?={\/plantuml})/s', $value, $tagMatch);
			$content = $tagMatch[2];
			//find attributes
			$attribPatterns = 'name|itemprop|loading|width|height|format';
			$allowedOnlineFormats = ['png', 'svg'];
			$allowedLocalFormats = array_merge($allowedOnlineFormats, ['eps', 'pdf', 'vdx', 'xmi', 'scxml', 'html', 'txt', 'utxt', 'latex']);
			/* Possible formats:
			 *   png     generate images using PNG format (default)
			 *   svg     generate images using SVG format
			 *   txt     generate images with ASCII art
			 * Additional formats for local PlantUML generation:
			 *   eps     generate images using EPS format
			 *   pdf     generate images using PDF format
			 *   vdx     generate images using VDX format
			 *   xmi     generate XMI file for class diagram
			 *   scxml   generate SCXML file for state diagram
			 *   html    generate HTML file for class diagram
			 *   utxt    generate images with ASCII art using Unicode characters
			 *   latex   generate images using LaTeX/Tikz format
			 */
			// default attributes
			$attr_format="png";
			$format = $attr_format; // default
			$attr_name="";
			$attr_itemprop="thumbnail";
			$attr_loading="lazy";
			$attr_width="1200";
			$attr_height="400";
            $attribMatches = [];
            preg_match_all('/('.$attribPatterns.')="(.*?)"/s', $tagMatch[1], $attribMatches);
			$possibleAttrs = explode('|', $attribPatterns);
			$cntAttribs = count($attribMatches[1]);
			for ($i = 0; $i < $cntAttribs; ++$i) {
				$attrName = $attribMatches[1][$i];
				if (in_array($attrName, $possibleAttrs)) {
					${'attr_' . $attrName} = $attribMatches[2][$i];
				}
			}
			// check format
			if (isset($attr_format) && ($attr_format != '')) {
				// select correct extension
				if(!$plantumlInstalled && in_array($attr_format, $allowedOnlineFormats)) {
					$format = $attr_format;
				} else if($plantumlInstalled && in_array($attr_format, $allowedLocalFormats)) {
					$format = $attr_format;
				}
			}
			// generate image
			if($plantumlInstalled) {
				// create image and the uml-file in images/plantuml/ only if local plantuml generation is enabled
				$imageDir = '/images/plantuml/';
				$fileDirName = JPATH_SITE.$imageDir;
				if(!is_dir($fileDirName)) {
					mkdir($fileDirName, 0777, true);
				}
				if(!is_file($fileDirName.'index.html')) {
					file_put_contents($fileDirName.'index.html', '<html><body></body></html>'); // to avoid listing	
				}
				if(!is_file($fileDirName.'README.txt')) {
						file_put_contents($fileDirName.'README.txt', 
						'This folder contains PlantUML diagrams generated by the PlantUML plugin.' . PHP_EOL .
						'See https://github.com/mattesh/plg_contentplantuml/ for HOWTO.' . PHP_EOL .
						'You can safely delete the contents of this folder - they will be regenerated automatically when needed.');
				}
				$token = '';
				if ($attr_name != '') {
					$token = preg_replace('/\s/i','', $attr_name);
					$token = iconv('UTF-8', 'ASCII//IGNORE', $token);
				}
				if($token == '') {
					$token = $article->alias;
					$token .= '_' . $cnt;
				}
				Log::add('Processing PlantUML diagram with token: ' . $token, Log::INFO);
				$fileUmlName = $fileDirName . $token . '.pu';
				$fileImageName = $fileDirName . $token . '.' . $format;
				$hrefImageName = $imageDir . $token . '.' . ($format === 'txt' ? 'atxt' : $format); //specialty of plantuml
				$fSave = false;
				if(is_file($fileUmlName) && is_file($fileImageName)) {
					$tmpPuFile = file_get_contents($fileUmlName);
					if($tmpPuFile != $content) {
						$fSave = true;
					}
				} else {
					$fSave = true;
				}
				if($fSave) {
					$optionFormat = ' -t'.$format;
					file_put_contents($fileUmlName, $content);
					$command = $plantumlPrg . ' -charset UTF-8'.$optionFormat.' '.$fileUmlName; // generates into same dir as .pu file
					Log::add('Generate local PlantUML: ' . $command, Log::INFO);
					shell_exec($command);
				}
			} else {
				$encode = encodep($content);
				$hrefImageName = "http://www.plantuml.com/plantuml/$format/{$encode}";
				Log::add('Using online PlantUML image: ' . $hrefImageName, Log::INFO);
			}
			$output= '<div class="plantuml"><img src="'.$hrefImageName.'" alt="PlantUML '.$attr_name.
					 '" itemprop="'.$attr_itemprop.
					 '" loading="'.$attr_loading.
					 '" width="'.$attr_width.
					 '" height="'.$attr_height.'"></div>';
			$article->text = str_replace($orig_value, $output, $article_text);
			Log::add('Replaced PlantUML tag with image element: ' . $output, Log::INFO);

        } // for plantuml
    }
}
