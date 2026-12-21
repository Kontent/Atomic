<?php

/**
 * @package     Joomla.Site
 * @subpackage  mod_menu
 *
 * @copyright   (C) 2009 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\Filter\OutputFilter;

// Shared renderer for the *_url and *_component menu item partials.
// Requires $atomicLinkIsComponent (bool) to be set by the requiring partial;
// the parent layouts route unknown item types to *_url, so the flag cannot
// be derived from $item->type.

$attributes = [];
$attributes['class'] = '';

if ($item->anchor_title) {
    $attributes['title'] = $item->anchor_title;
}

if ($item->anchor_css) {
    $attributes['class'] = $item->anchor_css;
}

if ($item->anchor_rel) {
    $attributes['rel'] = $item->anchor_rel;
}

if ($atomicLinkIsComponent && $item->id == $active_id) {
    $attributes['aria-current'] = 'location';

    if ($item->current) {
        $attributes['aria-current'] = 'page';
    }
}

$linktype = $item->title;

if ($item->menu_icon) {
    // The link is an icon
    if ($itemParams->get('menu_text', 1)) {
        // If the link text is to be displayed, the icon is added with aria-hidden
        $linktype = '<span class="p-2 ' . $item->menu_icon . '" aria-hidden="true"></span>' . $item->title;
    } else {
        // If the icon itself is the link, it needs a visually hidden text
        $linktype = '<span class="p-2 ' . $item->menu_icon . '" aria-hidden="true"></span><span class="visually-hidden">' . $item->title . '</span>';
    }
} elseif ($item->menu_image) {
    // The link is an image, maybe with its own class
    $image_attributes = [];

    if ($item->menu_image_css) {
        $image_attributes['class'] = $item->menu_image_css;
    }

    $linktype = HTMLHelper::_('image', $item->menu_image, $item->title, $image_attributes);

    if ($itemParams->get('menu_text', 1)) {
        $linktype .= '<span class="image-title">' . $item->title . '</span>';
    }
}

if ($item->browserNav == 1) {
    $attributes['target'] = '_blank';
    // rel applies to both url and component variants — deliberate hardening,
    // not a copy-paste artifact (unified in the 5.3.x security pass)
    $attributes['rel'] = 'noopener noreferrer';

    // URL items keep an author-set nofollow alongside the forced rel
    if (!$atomicLinkIsComponent && $item->anchor_rel == 'nofollow') {
        $attributes['rel'] .= ' nofollow';
    }
}

// Screen readers aren't told a link opens a new tab or window, so say so
if ($item->browserNav == 1 || $item->browserNav == 2) {
    $linktype .= '<span class="visually-hidden"> ' . Text::_($item->browserNav == 1 ? 'TPL_ATOMIC_OPENS_NEW_TAB' : 'TPL_ATOMIC_OPENS_NEW_WINDOW') . '</span>';
}

if ($item->browserNav == 2) {
    $options = 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes';

    // URL items append the module's window_open features
    if (!$atomicLinkIsComponent) {
        $options .= ',' . $params->get('window_open');
    }

    $attributes['onclick'] = "window.open(this.href, 'targetWindow', '" . $options . "'); return false;";
}

if ($item->level > 1) {
    $attributes['class'] .= ' dropdown-item';
} else {
    $attributes['class'] .= ' nav-link';
}


if (in_array($item->id, $path)) {
    $attributes['class'] .= ' active';
} elseif ($item->type === 'alias') {
    $aliasToId = $itemParams->get('aliasoptions');

    if (count($path) > 0 && $aliasToId == $path[count($path) - 1]) {
        $attributes['class'] .= ' active';
    } elseif (in_array($aliasToId, $path)) {
        $attributes['class'] .= ' alias-parent-active';
    }
}

echo HTMLHelper::_('link', OutputFilter::ampReplace(htmlspecialchars($item->flink, ENT_COMPAT, 'UTF-8', false)), $linktype, $attributes);

// A parent item's link goes to its own page, so the submenu gets its own
// toggle button (Bootstrap's split-dropdown pattern). Hover-open still works
// for mouse users; keyboard and touch users open the submenu with the button.
// data-bs-reference="parent" positions the menu under the whole item.
if ($item->deeper) {
    echo '<button type="button" class="atomic-subnav-toggle dropdown-toggle dropdown-toggle-split"'
        . ' data-bs-toggle="dropdown" data-bs-auto-close="outside" data-bs-reference="parent" aria-expanded="false">'
        . '<span class="visually-hidden">' . Text::sprintf('TPL_ATOMIC_SUBMENU_TOGGLE', htmlspecialchars((string) $item->title, ENT_QUOTES, 'UTF-8')) . '</span>'
        . '</button>';
}
