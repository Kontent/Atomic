<?php
/**
 * @package    Atomic
 * @copyright	 (c) 2009-2026 Ron Severdia. All rights reserved.
 * @license		 GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Joomla's color field plus a button that puts the color back to the field's
 * default="" in templateDetails.xml (hex or rgba). Used by any template color
 * setting: the Design tab colors, Header Background and Mask Icon Color. The
 * button is disabled while the color is already at its default. Only changes
 * the form; the user still saves.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ColorField;
use Joomla\CMS\Language\Text;

class JFormFieldDesigncolor extends ColorField
{
	public $type = 'Designcolor';

	// The shared click/sync script is added once per page, not once per field
	private static bool $scriptAdded = false;

	protected function getInput(): string
	{
		$input   = parent::getInput();
		$default = strtolower((string) $this->default);

		if ($default === '') {
			return $input;
		}

		if (!self::$scriptAdded) {
			self::$scriptAdded = true;
			Factory::getApplication()->getDocument()->getWebAssetManager()->addInlineScript(<<<'JS'
(function () {
  function norm(v) { return String(v || '').trim().toLowerCase(); }
  function setColor(el, value) {
    // Joomla's advanced color field is a jQuery MiniColors input; update it
    // through MiniColors so the swatch follows, else set the value directly.
    if (window.jQuery && window.jQuery.fn && window.jQuery.fn.minicolors && window.jQuery(el).data('minicolors-initialized')) {
      window.jQuery(el).minicolors('value', value);
    } else {
      el.value = value;
    }
    el.dispatchEvent(new Event('input', { bubbles: true }));
    el.dispatchEvent(new Event('change', { bubbles: true }));
  }
  function sync() {
    document.querySelectorAll('.atomic-color-reset').forEach(function (btn) {
      var el = document.getElementById(btn.dataset.target);
      if (el) btn.disabled = norm(el.value) === norm(btn.dataset.default);
    });
  }
  function start() {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('.atomic-color-reset');
      if (!btn) return;
      var el = document.getElementById(btn.dataset.target);
      if (el) { setColor(el, btn.dataset.default); sync(); }
    });
    document.addEventListener('input', sync, true);
    document.addEventListener('change', sync, true);
    sync();
    // MiniColors does not always fire native events while dragging, so also poll lightly
    setInterval(sync, 600);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();
JS);
		}

		$label = Text::sprintf('TPL_ATOMIC_DESIGNCOLOR_RESET', $default);
		$e     = fn (string $v) => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');

		return '<div class="d-flex align-items-start gap-2">'
			. '<div class="flex-grow-1">' . $input . '</div>'
			. '<button type="button" class="btn btn-outline-secondary atomic-color-reset"'
			. ' data-target="' . $e($this->id) . '" data-default="' . $e($default) . '"'
			. ' title="' . $e($label) . '" aria-label="' . $e($label) . '">'
			. '<span class="icon-refresh" aria-hidden="true"></span>'
			. '</button>'
			. '</div>';
	}
}
