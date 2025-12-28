About
=====
version    1.0.1
package    contentplantuml (plugin)
author     Mattes H. mattes_h@gmx.net
copyright  Copyright (c) 2025 Mattes H.
license    GNU/GPL license: https://www.gnu.org/copyleft/gpl.html

Description
===========
Adds a shortcode {plantuml} for generating plantuml diagrams. 

Use optional attribute name='file name' to define the image name to be used.
Also image parameters (itemprop=|loading=|width=|height=|format=) are possible and 
alt= is created out of the name attribute.

Additionally you can choose to use a server side install plantuml version instead of the webservice from http://www.plantuml.com 

The once generated images and uml-files are cached in the server under /images/plantuml/* and are updated only if the articles content does not match the text in the previously generated uml-file.

The image parameter **format=** let you select the file format of the generated image.

Possible formats via web service:
*   png     generate images using PNG format (default)
*   svg     generate images using SVG format
Additional formats for local PlantUML generation:
*   txt     generate images with ASCII art (atxt)
*   eps     generate images using EPS format
*   pdf     generate images using PDF format
*   vdx     generate images using VDX format
*   xmi     generate XMI file for class diagram
*   scxml   generate SCXML file for state diagram
*   html    generate HTML file for class diagram
*   utxt    generate images with ASCII art using Unicode characters
*   latex   generate images using LaTeX/Tikz format
