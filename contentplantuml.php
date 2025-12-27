<?php
/**
 * @version    1.0.0
 * @package    contentplantuml (plugin)
 * @author     Mattes H. mattes_h@gmx.net
 * @copyright  Copyright (c) 2022 Mattes H.
 * @license    GNU/GPL license: https://www.gnu.org/copyleft/gpl.html
 */

//kill direct access
defined('_JEXEC') || die;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Factory;

// according to https://plantuml.com/de/code-php
function encodep($text) {
	 // $data = strip_tags($text);
     $data = utf8_encode($text);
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
    public function onContentPrepare($context, &$article, &$params, $page = 0)
    {
		$article_text = $article->text;
		$tinymce_on = false;
		if(preg_match('/<p>\s*{plantuml/', $article_text, $th)) {
			// echo "Found TineMCE";
			$tinymce_on = true;
			preg_match_all('/<p>{plantuml.*?\/plantuml}<\/p>/s', $article_text, $matches);
		} else {
			preg_match_all('/{plantuml.*?\/plantuml}/s', $article_text, $matches);
		}
		$plantumlInstalled = false;

        //for each match
        foreach ($matches[0] as $orig_value) {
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
            preg_match('/(?<={plantuml)(.*?})(.*?)(?={\/plantuml})/s', $value, $tagMatch);
			$content = $tagMatch[2];
			$attribPatterns = 'name|itemprop|loading|width|height';
			$attr_name="";
			$attr_itemprop="thumbnail";
			$attr_loading="lazy";
			$attr_width="1200";
			$attr_height="400";
            preg_match_all('/('.$attribPatterns.')="(.*?)"/s', $tagMatch[1], $attribMatches);
			$cntAttribs = count($attribMatches[1]);
			for ($i = 0; $i < $cntAttribs; ++$i) {
				if ($attribMatches[1][$i] == 'name') {
					$attr_name=$attribMatches[2][$i];
				} else
				if ($attribMatches[1][$i] == 'width') {
					$attr_width=$attribMatches[2][$i];
				} else
				if ($attribMatches[1][$i] == 'height') {
					$attr_height=$attribMatches[2][$i];
				}
			}
			
			$fileDirName = JPATH_SITE.'/images/plantuml/';
			if(!is_dir($fileDirName)) {
				mkdir($fileDirName, 0777, true);
			}
			$token = '';
			if ($attr_name != '') {
				$token = preg_replace('/\s/i','', $attr_name);
				$token = iconv('UTF-8', 'ASCII//IGNORE', $token);
			}
			if($token == '') {
				$token = $article->alias;
			}
			if($plantumlInstalled) {
				$fileUmlName = $fileDirName . $token . '.pu';
				$fileImageName = '/images/plantuml/' . $token . '.png';
				$fSave = false;
				if(is_file($fileUmlName)){
					$tmpPuFile = file_get_contents($fileUmlName);
					if($tmpPuFile != $content) {
						$fSave = true;
					}
				} else {
						$fSave = true;
				}
				if($fSave) {
					file_put_contents($fileUmlName, $content);
					$command = 'plantuml -charset UTF-8 '.$fileUmlName;
					shell_exec($command);
				}
			} else {
				$encode = encodep($content);
				$fileImageName = "http://www.plantuml.com/plantuml/img/{$encode}";
			}
			$output= '<div class="plantuml"><img src="'.$fileImageName.'" alt="PlantUML '.$attr_name.'" itemprop="'.$attr_itemprop.'" loading="'.$attr_loading.'"  width="'.$attr_width.'" height="'.$attr_height.'"></div>';
			$article->text = str_replace($orig_value, $output, $article_text);

        } // for plantuml
    }
}
