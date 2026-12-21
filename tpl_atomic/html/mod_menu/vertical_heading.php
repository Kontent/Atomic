<?php

/**
 * @package     Joomla.Site
 * @subpackage  mod_menu
 *
 * @copyright   (C) 2012 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;

$title      = $item->anchor_title ? ' title="' . htmlspecialchars((string) $item->anchor_title, ENT_QUOTES, 'UTF-8') . '"' : '';
$anchor_css = $item->anchor_css ?: '';

// Menu titles are user content (text-filtered by com_menus on save), not
// language keys — escape them, don't run them through Text::_().
$itemTitle = htmlspecialchars((string) $item->title, ENT_QUOTES, 'UTF-8');
$linktype  = $itemTitle;

if ($item->menu_icon) {
    // The link is an icon
    if ($itemParams->get('menu_text', 1)) {
        // If the link text is to be displayed, the icon is added with aria-hidden
        $linktype = '<span class="p-2 ' . $item->menu_icon . '" aria-hidden="true"></span>' . $itemTitle;
    } else {
        // If the icon itself is the link, it needs a visually hidden text
        $linktype = '<span class="p-2 ' . $item->menu_icon . '" aria-hidden="true"></span><span class="visually-hidden">' . $itemTitle . '</span>';
    }
} elseif ($item->menu_image) {
    // The link is an image, maybe with its own class
    $image_attributes = [];

    if ($item->menu_image_css) {
        $image_attributes['class'] = $item->menu_image_css;
    }

    // HTMLHelper escapes the alt text itself — pass the raw title
    $linktype = HTMLHelper::_('image', $item->menu_image, $item->title, $image_attributes);

    if ($itemParams->get('menu_text', 1)) {
        $linktype .= '<span class="image-title">' . $itemTitle . '</span>';
    }
}
$attr = '';
$class = 'nav-item-heading ' . $anchor_css;
if ( $item->level > 1) {
    $class .= ' dropdown-item';
} else {
    $class .= ' nav-link';
}
if ($item->deeper) {
    $class .= ' dropdown-toggle';
    $attr .= ' data-bs-toggle="dropdown"';
    $attr .= ' aria-expanded="false"';
    $attr .= ' data-bs-auto-close="outside"';
}


if (in_array($item->id, $path)) {
    $class .= ' active';
} elseif ($item->type === 'alias') {
    $aliasToId = $itemParams->get('aliasoptions');

    if (count($path) > 0 && $aliasToId == $path[count($path) - 1]) {
        $class .= ' active';
    } elseif (in_array($aliasToId, $path)) {
        $class .= ' alias-parent-active';
    }
}
?>
<?php // A heading with children is the submenu toggle, so it must be a button the keyboard can reach ?>
<?php $tag = $item->deeper ? 'button type="button"' : 'span'; ?>
<<?php echo $tag; ?> class="<?php echo $class; ?>"<?php echo $attr; ?><?php echo $title; ?>><?php echo $linktype; ?></<?php echo $item->deeper ? 'button' : 'span'; ?>>
