<?php
/**
 * @package    Atomic
 * @copyright	 (c) 2009-2026 Ron Severdia. All rights reserved.
 * @license		 GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Read-only field for the Design tab: shows WCAG AA contrast results for the
 * light and dark color settings and updates live as colors change. Empty
 * colors, and colors still at their default, are checked at their Atomic
 * baseline value (atomicDesignBaseline()),
 * which depends on whether Atomic Styles is on.
 * Stores no value.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;

require_once dirname(__DIR__, 2) . '/helper.php';

class JFormFieldContrastcheck extends FormField
{
	public $type = 'Contrastcheck';

	protected function getInput(): string
	{
		// Field ids look like "jform_params_designcontrast"; derive the shared prefix
		$prefix = substr($this->id, 0, -strlen($this->fieldname));
		$outId  = $this->id . '_out';

		$config = [
			'prefix'  => $prefix,
			'out'     => $outId,
			'styles'   => $this->getName('atomicstyles'),
			'baseline' => ['on' => atomicDesignBaseline(true), 'off' => atomicDesignBaseline(false)],
			'defaults' => atomicDesignDefaults(),
			'text'    => [
				'button' => Text::_('TPL_ATOMIC_DESIGNCONTRAST_BUTTON'),
				'links'  => Text::_('TPL_ATOMIC_DESIGNCONTRAST_LINKS'),
				'body'   => Text::_('TPL_ATOMIC_DESIGNCONTRAST_TEXT'),
				'light'  => Text::_('TPL_ATOMIC_DESIGNCONTRAST_LIGHT'),
				'dark'   => Text::_('TPL_ATOMIC_DESIGNCONTRAST_DARK'),
				'pass'   => Text::_('TPL_ATOMIC_DESIGNCONTRAST_PASS'),
				'fail'   => Text::_('TPL_ATOMIC_DESIGNCONTRAST_FAIL'),
			],
		];

		// Same math as atomicLuminance()/atomicContrast() in helper.php
		$js = <<<'JS'
(function (cfg) {
  function hex(v) {
    v = String(v || '').trim().toLowerCase();
    var m = v.match(/^#([0-9a-f])([0-9a-f])([0-9a-f])$/);
    if (m) return '#' + m[1] + m[1] + m[2] + m[2] + m[3] + m[3];
    return /^#[0-9a-f]{6}$/.test(v) ? v : '';
  }
  function lum(h) {
    var c = [1, 3, 5].map(function (i) {
      var v = parseInt(h.substr(i, 2), 16) / 255;
      return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
    });
    return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
  }
  function ratio(a, b) {
    var x = lum(a), y = lum(b);
    return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05);
  }
  function val(name) {
    var el = document.getElementById(cfg.prefix + name);
    return el ? el.value : '';
  }
  // Like atomicDesignColor(): a color equal to its Atomic default is not an override
  function override(name) {
    var v = hex(val(name));
    return v === cfg.defaults[name] ? '' : v;
  }
  function row(label, r) {
    var ok = r >= 4.5;
    return '<tr><td>' + label + '</td><td class="text-end">' + r.toFixed(1) + ':1</td><td class="text-end">'
      + '<span class="badge ' + (ok ? 'bg-success' : 'bg-danger') + '">' + (ok ? cfg.text.pass : cfg.text.fail) + '</span></td></tr>';
  }
  var last = '';
  function render() {
    var out = document.getElementById(cfg.out);
    if (!out) return;
    var styles = document.querySelector('input[name="' + cfg.styles + '"]:checked');
    var base = cfg.baseline[styles && styles.value === '0' ? 'off' : 'on'];
    var html = '', key = '';
    ['light', 'dark'].forEach(function (mode) {
      var s = mode === 'dark' ? 'dark' : '', b = base[mode];
      var p = override('designprimary' + s);
      var bgSet = override('designbg' + s);
      var bg = bgSet || b.bg;
      // Same rules as atomicBuildDesignTokens(): text follows an overridden background,
      // button text follows an overridden primary; anything unset stays at the baseline.
      var text = bgSet ? (ratio(bg, '#f1f5f9') > ratio(bg, '#0f172a') ? '#f1f5f9' : '#0f172a') : b.text;
      var btn = p || b.button;
      var onBtn = p ? (ratio(p, '#ffffff') >= ratio(p, '#0f172a') ? '#ffffff' : '#0f172a') : b.onbutton;
      var link = p || b.link;
      key += btn + link + bg + text;
      html += '<tr class="table-light"><th colspan="3">' + cfg.text[mode] + '</th></tr>'
        + row(cfg.text.button, ratio(btn, onBtn))
        + row(cfg.text.links, ratio(link, bg))
        + row(cfg.text.body, ratio(text, bg));
    });
    if (key === last) return;
    last = key;
    out.innerHTML = '<table class="table table-sm mb-0" style="max-width:28rem">' + html + '</table>';
  }
  function start() {
    render();
    // Joomla's color picker does not always fire native input/change events, so poll lightly
    setInterval(render, 600);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})
JS;

		Factory::getApplication()->getDocument()->getWebAssetManager()
			->addInlineScript($js . '(' . json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ');');

		return '<div id="' . htmlspecialchars($outId, ENT_QUOTES, 'UTF-8') . '" aria-live="polite"></div>';
	}
}
