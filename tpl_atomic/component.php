<?php
/**
 * @package    Atomic
 * @copyright	 (c) 2009-2026 Ron Severdia. All rights reserved.
 * @license		 GNU General Public License version 2 or later; see LICENSE.txt
 */

// Escaping convention: dynamic output is escaped with htmlspecialchars(..., ENT_QUOTES, 'UTF-8')
// at the point of definition where possible. Only the documented Super-Admin raw-HTML params
// (bootstrapcdn, jquerycdn, headergooglefont, bodygooglefont, fontawesomecdn) and the four
// custom-code hooks (codeafterhead/codebeforehead/codeafterbody/codebeforebody) echo raw.

defined('_JEXEC') or die;

require_once __DIR__ . '/helper.php';

use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Helper\UserGroupsHelper;

$app   = Factory::getApplication();
$input = $app->getInput();
$wa    = $this->getWebAssetManager();

//	Get user group for attribute (sanitizeForDataAttr lives in helper.php)

$user     = $app->getIdentity();
$dataUser = '';

if (!$user->guest) {
    $groupIds  = $user->getAuthorisedGroups();
    $allGroups = UserGroupsHelper::getInstance()->getAll();

    if (!empty($groupIds)) {
        $highestGroupId = max($groupIds);

        if (isset($allGroups[$highestGroupId])) {
            $groupTitle = $allGroups[$highestGroupId]->title;
            $sanitized  = sanitizeForDataAttr($groupTitle);
            $dataUser   = 'user-' . $sanitized;
        }
    }
}

//	Get the alias of the current menu item
$active = $app->getMenu()->getActive();

//	Get Joomla template variables
$option    = $input->getCmd('option', '');
$view      = $input->getCmd('view', '');
$itemid    = $input->getCmd('Itemid', '');
$menu      = $app->getMenu()->getActive();
$pageclass = $menu !== null ? $menu->getParams()->get('pageclass_sfx', '') : '';
$wrapper   = $this->params->get('fluidContainer') ? 'wrapper-fluid' : 'wrapper-static';
$root      = htmlspecialchars((string) Uri::root(true), ENT_QUOTES, 'UTF-8');

//	Assign template params
$bodyfont         = $this->params->get('bodyfont');
$bodyfontname     = $this->params->get('bodyfontname');
$bodymenu         = $this->params->get('bodymenu');
$bodygooglefont   = $this->params->get('bodygooglefont');
$bootstrapcdn     = $this->params->get('bootstrapcdn');
$bootstrapsource  = $this->params->get('bootstrapsource', 2);
$bsfixjoomla      = $this->params->get('bsfixjoomla', 1);
$bsthemes         = $this->params->get('bsthemes');
$codeafterbody    = $this->params->get('codeafterbody');
$codeafterhead    = $this->params->get('codeafterhead');
$codebeforebody   = $this->params->get('codebeforebody');
$codebeforehead   = $this->params->get('codebeforehead');
$atomicjs         = $this->params->get('atomicjs', 0);
$atomicstyles     = $this->params->get('atomicstyles', 0);
$customcssfile    = $this->params->get('customcssfile');
$cachebusting     = (int) $this->params->get('cachebusting', 0);
$customjs         = $this->params->get('customjs');
$fluidcontainer   = $this->params->get('fluidcontainer');
$fontawesome      = $this->params->get('fontawesome');
$fontawesomecdn   = $this->params->get('fontawesomecdn');
$gacode           = preg_replace('/[^A-Za-z0-9\-]/', '', (string) $this->params->get('gacode'));
$headerfont       = $this->params->get('headerfont');
$headergooglefont = $this->params->get('headergooglefont');
$headerfontname   = $this->params->get('headerfontname');
// CSS-value whitelist: emitted inside an inline <style> block, so restrict to color syntax
$headerbackground = preg_replace('/[^a-zA-Z0-9#(),.%\/\s-]/', '', (string) $this->params->get('headerbackground', 'rgba(0, 0, 0, 0)'));
$jqlibrary        = $this->params->get('jqlibrary');
$jquerycdn        = $this->params->get('jquerycdn');
$killgenerator    = $this->params->get('killgenerator');
$loadbsicons      = $this->params->get('loadbsicons');
$scrollreveal     = $this->params->get('scrollreveal');
$systemFontHeader = $this->params->get('systemFontHeader', '');
$systemFontBody   = $this->params->get('systemFontBody', '');
$casspositions    = $this->params->get('casspositions');

$feediting = (int) $this->params->get('feediting', 0);
	$dataEditingAttr = $feediting === 1
    ? ' data-editing="no"'
    : '';

$theme = trim((string) $this->params->get('theme', ''));
	$dataThemeAttr = $theme !== ''
    ? ' data-theme="' . htmlspecialchars($theme, ENT_QUOTES, 'UTF-8') . '"'
    : '';

$usergroupdata = (int) $this->params->get('usergroupdata', 0);
	if ($usergroupdata === 1 && !empty($dataUser)) {
	  $dataUserEscaped = htmlspecialchars($dataUser, ENT_QUOTES, 'UTF-8');
	  $dataUserAttr    = ' data-user="' . $dataUserEscaped . '"';
	} else {
	  $dataUserAttr = '';
	}

$bstheme					= $this->params->get('bstheme', '');
$bsthemecustom				= trim((string) $this->params->get('bsthemecustom', ''));
	if ($bstheme === 'custom') {
    // Conservative case-preserving whitelist: value is reused in the data-bs-theme
    // attribute and the defaultTheme JS string; excludes quotes/backslashes/angle brackets
    $bstheme = $bsthemecustom !== '' ? preg_replace('/[^A-Za-z0-9._:-]/', '', $bsthemecustom) : '';
} elseif (!in_array($bstheme, ['light', 'dark', 'auto'])) {
    $bstheme = ''; // "None (Default)": omit data-bs-theme attribute
} else {
    $bstheme = strtolower($bstheme);
}

// Resolve the initial data-bs-theme attribute for the <html> tag.
// Bootstrap only recognizes 'light' and 'dark'. 'auto' is not valid.
// For 'auto', default to 'light' as a no-JS fallback — the inline
// script at the top of <head> immediately corrects it based on
// localStorage + system preference, preventing any flash.
$bsthemeInitial = $bstheme;
if ($bsthemeInitial === 'auto') {
    $bsthemeInitial = 'light';
}

$headerfontfamily   = getGoogleFontFamily($headerfont, 'header', $headerfont == 13 ? $systemFontHeader : $headerfontname);
$bodyfontfamily     = getGoogleFontFamily($bodyfont, 'body', $bodyfont == 13 ? $systemFontBody : $bodyfontname);
$isheadergooglefont = isGoogleFont($headerfont);
$isbodygooglefont   = isGoogleFont($bodyfont);

$containerClass = $fluidcontainer ? 'container-fluid' : 'container';

$typescale = $this->params->get('typescale', '0');
$typescaleMap = ['1' => 'major-third', '2' => 'minor-third', '3' => 'major-second', '4' => 'minor-second'];
$dataTypescaleAttr = isset($typescaleMap[(string) $typescale]) ? ' data-typescale="' . $typescaleMap[(string) $typescale] . '"' : '';

// ── PreloadManager preconnect hints ─────────────────────────
$preloadManager = $this->getPreloadManager();

if ($isheadergooglefont || $isbodygooglefont) {
	$preloadManager->preconnect('https://fonts.googleapis.com');
	$preloadManager->preconnect('https://fonts.gstatic.com', ['crossorigin' => '']);
}

$cdnHints = [];
if ($bootstrapsource == 2 || $loadbsicons == 1 || ($bootstrapsource >= 6 && $bootstrapsource <= 14)) {
	$cdnHints[] = 'https://cdn.jsdelivr.net';
}
if ($fontawesome == 2 || $fontawesome == 3) {
	$cdnHints[] = 'https://cdnjs.cloudflare.com';
}
if ($scrollreveal == 1) {
	$cdnHints[] = 'https://unpkg.com';
}
foreach (array_unique($cdnHints) as $cdn) {
	$preloadManager->preconnect($cdn);
}

// ── Lazy-loaded third-party stylesheets  ─────────────────────
if ($isheadergooglefont || $isbodygooglefont) {
	$fontsToLoad = array_unique([$headerfont, $bodyfont]);
	foreach ($fontsToLoad as $font) {
		if ($font && isGoogleFont($font)) {
			$fontHtml = getGoogleFontLink($font);
			if (preg_match('/href="([^"]+)"/', $fontHtml, $m)) {
				$wa->registerAndUseStyle('atomic.font.' . $font, $m[1], [], [
					'media' => 'print', 'onload' => "this.media='all'"
				]);
			}
		}
	}
}

if ($fontawesome == 1 || $fontawesome == 6) {
	$wa->registerAndUseStyle('atomic.fontawesome', 'media/system/css/joomla-fontawesome.min.css', [], [
		'media' => 'print', 'onload' => "this.media='all'"
	]);
} elseif ($fontawesome == 2) {
	$wa->registerAndUseStyle('atomic.fontawesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css', [], [
		'integrity' => 'sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==',
		'crossorigin' => 'anonymous', 'referrerpolicy' => 'no-referrer',
		'media' => 'print', 'onload' => "this.media='all'"
	]);
}

if ($loadbsicons == 1) {
	$wa->registerAndUseStyle('atomic.bsicons', 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css', [], [
		'media' => 'print', 'onload' => "this.media='all'"
	]);
}

// ── Web Asset Manager: Atomic CSS/JS  ────────────────────────
if ($atomicstyles == 1) {
	$wa->useStyle('template.atomic.atomicstyles');
}

if ($bsthemes == 1) {
	$wa->useScript('template.atomic.themeswitcher');
}
if ($atomicjs == 1) {
	$wa->useScript('template.atomic.atomicjs');
}
if ($customjs == 1) {
	$wa->useScript('template.atomic.js');
}

?>
<!DOCTYPE html>

<html lang="<?php echo $this->language; ?>" dir="<?php echo $this->direction; ?>"<?php echo $bsthemeInitial !== '' ? ' data-bs-theme="' . htmlspecialchars($bsthemeInitial, ENT_QUOTES, 'UTF-8') . '"' : ''; ?>
  <?php echo $dataThemeAttr . $dataEditingAttr . $dataTypescaleAttr; ?>>
	<head>
		<?php // Inline theme resolution — runs before any CSS to prevent flash of wrong theme.
			  // Deliberately stays inline-in-place (NOT a WAM inline asset): the no-flash
			  // guarantee requires it to execute before any stylesheet, and WAM inline
			  // scripts render later in <head>. Strict-CSP sites should allow it via a
			  // hash or the core HTTP Headers plugin's inline-script handling.
		if ($bstheme !== '') : ?>
		<script>(function(){var d=document.documentElement,s=localStorage.getItem('theme'),t=s||'<?php echo htmlspecialchars($bstheme, ENT_QUOTES, 'UTF-8'); ?>';if(t==='auto'){t=window.matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';}d.setAttribute('data-bs-theme',t);})()</script>
		<?php endif; ?>
		<?php // Preconnect hints and Google Font links are now handled by
			  // PreloadManager and Web Asset Manager
			  // in the PHP section above. ?>

		<?php	//	Add custom code after opening head tag
			if($codeafterhead != null) : ?>
			<?php echo $codeafterhead; // Intentional raw output: Super-Admin custom-code hook
			?>
		<?php endif; ?>

		<jdoc:include type="metas" />

		<?php	//	Remove Joomla generator tag
			if($killgenerator == 1) : ?>
			<?php $this->setMetaData('generator',''); ?>
		<?php endif; ?>

   	 	<meta name="viewport" content="width=device-width, initial-scale=1">

		<?php	//	Load Bootstrap or Bootswatch theme.
				//	Deliberately manual (NOT migrated to WAM): the WAM styles block renders
				//	at <jdoc:include type="styles" /> — after the raw Google-font params and
				//	the inline :root style — while Bootstrap must stay first; and inside WAM
				//	only dependencies (not weights) hard-guarantee ordering against unknown
				//	extension styles, so bootstrap-before-extension-styles cannot be proven.
			if($bootstrapsource == 1 || $bootstrapsource == 3 || $bootstrapsource == 4) : ?>
				<link rel="stylesheet" href="<?php echo $root ?>/media/vendor/bootstrap/css/bootstrap.min.css">

			<?php elseif($bootstrapsource == 2) : ?>
				<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

			<?php elseif($bootstrapsource == 5) : ?>
				<?php echo $bootstrapcdn; // Intentional raw output: Super-Admin raw-HTML param ?>

			<?php elseif($bootstrapsource == 6) : ?>
				<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.8/dist/cosmo/bootstrap.min.css" integrity="sha384-QOrayDhdkHbTAsh/gb0iGlDY/xHwI3sdDvyHkxnfpY20Y+Pa8aRHFXmLQYklmIx/" crossorigin="anonymous">
			<?php elseif($bootstrapsource == 7) : ?>
				<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.8/dist/flatly/bootstrap.min.css" integrity="sha384-MZ3pnZEBOL1wAG2nrP+M1A9LCApF229c39UC+1T3B96aI3VjuAWMeb1I99GMJacE" crossorigin="anonymous">
			<?php elseif($bootstrapsource == 8) : ?>
				<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.8/dist/minty/bootstrap.min.css" integrity="sha384-7cNn55KSVPdYzfuegchZCGqbVrV6ksXrmgEb1VZbPHSwQqCFDFTrQfg8MsZmSI7u" crossorigin="anonymous">
			<?php elseif($bootstrapsource == 9) : ?>
				<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.8/dist/spacelab/bootstrap.min.css" integrity="sha384-6O06/mG6zTPV5qcszBfW91idf95OvvBVrsSlQ23AP7bq5TYK0Gh4lmmHSf47i/B2" crossorigin="anonymous">
			<?php elseif($bootstrapsource == 10) : ?>
				<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.8/dist/yeti/bootstrap.min.css" integrity="sha384-OMwG/TAHy7NRQbZ6SZ/45S4g8n76iLIAkbYP8evydAdSZiO97yIyh5g2zThHlY8r" crossorigin="anonymous">
			<?php elseif($bootstrapsource == 11) : ?>
				<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.8/dist/cyborg/bootstrap.min.css" integrity="sha384-qxGSw6SRX7woR/PK/wbYrdowFJ2DdFQF+nwWswHGKp+jqtYAQKCvBzB/3b+Pjx6W" crossorigin="anonymous">
			<?php elseif($bootstrapsource == 12) : ?>
				<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.8/dist/darkly/bootstrap.min.css" integrity="sha384-t2UKecXY6tDoQIsEiNhYTaTFWmoHgQT7MV80h9huTejPYLkdgaOHv8ssDrS3Cdcw" crossorigin="anonymous">
			<?php elseif($bootstrapsource == 13) : ?>
				<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.8/dist/slate/bootstrap.min.css" integrity="sha384-qhrBcipvKS9sQcI3lcoXpdKNs9jmQAunazzwZW3aZeuFMoRih2NYJIDsr6XTFndn" crossorigin="anonymous">
			<?php elseif($bootstrapsource == 14) : ?>
				<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.8/dist/superhero/bootstrap.min.css" integrity="sha384-fU437/gCPFVIYQG5/RnXUGGh+prGONHn6C9GslvteaFVmNCeul6aHunWDz85bM78" crossorigin="anonymous">
		<?php endif; ?>

		<?php	//	Load Google Fonts
			if(($headerfont == 1) && ($headerfontname != null)) : ?>
			<?php echo $headergooglefont; // Intentional raw output: Super-Admin raw-HTML param ?>
		<?php endif; ?>
		<?php if(($bodyfont == 1) && ($bodyfontname != null)) : ?>
			<?php echo $bodygooglefont; // Intentional raw output: Super-Admin raw-HTML param ?>
		<?php endif; ?>

		<?php
			$rootParts = [];
			$extraCSS  = [];

			if ($headerbackground !== "rgba(0, 0, 0, 0)") {
				$rootParts[] = '--atomic-header-background-color: ' . $headerbackground;
			}

			if ($headerfont != 2) {
				$rootParts[] = '--atomic-header-font: ' . $headerfontfamily;
			}

			if ($bodyfont != 2) {
				$rootParts[] = '--atomic-body-font: ' . ($bodyfont != 0 ? $bodyfontfamily : 'var(--bs-body-font-family)');
			}

			if ($feediting === 1) {
				$extraCSS[] = 'html[data-editing="no"] .jmodedit, html[data-editing="no"] .jmenuedit, html[data-editing="no"] div[role="tooltip"] { display: none !important; }';
			}

			if (!empty($rootParts) || !empty($extraCSS)) {
				$style = '<style>';
				if (!empty($rootParts)) {
					$style .= ':root {' . implode(';', $rootParts) . ';}';
				}
				$style .= implode('', $extraCSS);
				$style .= '</style>';
				echo $style;
			}
			?>

		<?php	//	Load FontAwesome JS or custom snippet (CSS cases handled by Web Asset Manager)
		if($fontawesome == 3) : ?>
			<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/js/all.min.js" integrity="sha512-6BTOlkauINO65nLhXhthZMtepgJSghyimIalb+crKRPhvhmsCdnIuGcVbR5/aQY2A+260iC1OPy1oCdB6pSSwQ==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
		<?php elseif($fontawesome == 4 || $fontawesome == 5) : ?>
			<?php echo $fontawesomecdn; // Intentional raw output: Super-Admin raw-HTML param ?>
		<?php endif; ?>

		<?php //	Web Asset Manager outputs: lazy Google Fonts, lazy FontAwesome CSS,
			  //	lazy BS Icons, atomicstyles.min.css, plus Joomla extension styles. ?>
		<jdoc:include type="styles" />

		<?php //	atomic.min.css and template.css are loaded outside WAM so they
			  //	always appear after any third-party extension stylesheets. ?>
		<?php if ($bsfixjoomla == 1) : ?>
		<link rel="stylesheet" href="<?php echo $root; ?>/media/templates/site/atomic/css/atomic.min.css">
		<?php endif; ?>
		<?php if ($customcssfile == 1) : ?>
		<?php
			$templateCssPath = JPATH_ROOT . '/templates/atomic/css/template.css';
			$templateCssVer  = ($cachebusting == 1 && is_file($templateCssPath)) ? '?v=' . filemtime($templateCssPath) : '';
		?>
		<link rel="stylesheet" href="<?php echo $root; ?>/templates/atomic/css/template.css<?php echo $templateCssVer; ?>">
		<?php endif; ?>

		<?php // Fallback for lazy-loaded stylesheets when JavaScript is disabled ?>
		<noscript>
		<?php if ($fontawesome == 1 || $fontawesome == 6) : ?>
			<link rel="stylesheet" href="<?php echo $root ?>/media/system/css/joomla-fontawesome.min.css">
		<?php elseif ($fontawesome == 2) : ?>
			<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
		<?php endif; ?>
		<?php if ($loadbsicons == 1) : ?>
			<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
		<?php endif; ?>
		</noscript>

		<?php	//	Load jQuery manually, BEFORE the WAM scripts block, so scripts that
				//	use jQuery without declaring a web-asset dependency keep working
				//	(kept out of WAM deliberately — order preservation over migration). ?>
		<?php if ($jqlibrary == 0) : ?>
			<script src="<?php echo $root; ?>/media/vendor/jquery/js/jquery.min.js"></script>
		<?php elseif ($jqlibrary == 1) : ?>
			<script src="https://code.jquery.com/jquery-4.0.0.min.js" integrity="sha384-fgGyf7Mo7DURSOMnOy7ed+dkq5Job205Gnzu6QIg0BOHKaqt4D76Dt8VlDCzcMHV" crossorigin="anonymous"></script>
		<?php elseif ($jqlibrary == 2) : ?>
			<script src="https://code.jquery.com/jquery-4.0.0.slim.min.js" integrity="sha384-tcspKDb5tWvyRCOWzevlAeQgHeEzYdUHJpcgnIhcP9w4CnfD7DLAcS+k9QzLbRJO" crossorigin="anonymous"></script>
		<?php endif; ?>
		<?php if ($jqlibrary == 3) : ?>
			<?php echo $jquerycdn; // Intentional raw output: Super-Admin raw-HTML param ?>
		<?php endif; ?>

		<?php	//	Theme switcher default theme — a WAM inline asset pinned directly before
				//	themeswitcher.min.js (its only consumer), so the core HTTP Headers (CSP)
				//	plugin can nonce it.
			if($bsthemes == 1) :
				$wa->addInlineScript(
					"var defaultTheme = '" . htmlspecialchars($bstheme ?: 'light', ENT_QUOTES, 'UTF-8') . "';",
					['position' => 'before'],
					[],
					['template.atomic.themeswitcher']
				);
			endif; ?>

		<?php //	Web Asset Manager outputs: jQuery, defaultTheme inline + themeswitcher.min.js,
			  //	atomic.js, template.js, Bootstrap component scripts (Joomla-vendor cases),
			  //	GA4 inline bootstrap, plus Joomla core scripts. ?>
		<jdoc:include type="scripts" />

		<?php	//	Use Scroll Reveal
			if($scrollreveal == 1) : ?>
				<script src="https://unpkg.com/scrollreveal"></script>
		<?php endif; ?>

		<?php	//	Add custom code before closing head tag
			if($codebeforehead != null) : ?>
				<?php echo $codebeforehead; // Intentional raw output: Super-Admin custom-code hook
		?>
		<?php endif; ?>

		<?php	//	Add Google Analytics tag if configured. Kept manual, AFTER the
				//	codebeforehead hook, so consent-mode defaults injected via that hook
				//	keep running before the gtag queue initializes (strict-CSP sites can
				//	allow this block via hash or Joomla's core HTTP Headers plugin).
		if($gacode != null) : ?>
		<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo $gacode; ?>"></script>
		<script>
			window.dataLayer = window.dataLayer || [];
			function gtag(){dataLayer.push(arguments);}
			gtag('js', new Date());
			gtag('config', '<?php echo $gacode; ?>');
		</script>
		<?php endif; ?>

	</head>

<?php
$activeAlias     = ($active !== null) ? htmlspecialchars($active->alias, ENT_QUOTES, 'UTF-8') : '';
$defaultBodyClass = 'contentpane component ' . $option . ' ' . $wrapper . ' view-' . $view
    . ($itemid    ? ' itemid-' . $itemid   : '')
    . ($pageclass ? ' ' . htmlspecialchars($pageclass, ENT_QUOTES, 'UTF-8') : '')
    ;
?>
<?php if ($bodymenu == 1) : // Append Class ?>
	<body class="<?php echo trim($defaultBodyClass . ' ' . $activeAlias); ?>"<?php echo $dataUserAttr; ?>>
<?php elseif ($bodymenu == 2) : // Append ID ?>
	<body id="<?php echo $activeAlias; ?>" class="<?php echo $defaultBodyClass; ?>"<?php echo $dataUserAttr; ?>>
<?php elseif ($bodymenu == 3) : // Append Class & ID ?>
	<body id="<?php echo $activeAlias; ?>" class="<?php echo trim($defaultBodyClass . ' ' . $activeAlias); ?>"<?php echo $dataUserAttr; ?>>
<?php elseif ($bodymenu == 4) : // Replace — Class only ?>
	<body class="<?php echo $activeAlias; ?>"<?php echo $dataUserAttr; ?>>
<?php elseif ($bodymenu == 5) : // Replace — ID only ?>
	<body id="<?php echo $activeAlias; ?>"<?php echo $dataUserAttr; ?>>
<?php elseif ($bodymenu == 6) : // Replace — Class & ID ?>
	<body id="<?php echo $activeAlias; ?>" class="<?php echo $activeAlias; ?>"<?php echo $dataUserAttr; ?>>
<?php elseif ($casspositions == 1) : ?>
	<body class="cassiopeia"<?php echo $dataUserAttr; ?>>
<?php else : ?>
	<body class="<?php echo $defaultBodyClass; ?>"<?php echo $dataUserAttr; ?>>
<?php endif; ?>

	<?php	//	Add custom code after opening body tag
		if($codeafterbody != null) : ?>
		<?php echo $codeafterbody; // Intentional raw output: Super-Admin custom-code hook ?>
	<?php endif; ?>

	<?php if ($this->countModules('alert', true)) : ?>
		<div class="alertbar">
			<div class="<?php echo $containerClass; ?>">
				<div class="row">
					<jdoc:include type="modules" name="alert" title="Alerts" style="none" />
				</div>
			</div>
		</div>
	<?php endif; ?>

    <main>
		<jdoc:include type="message" />
		<jdoc:include type="component" />
	</main>

		<?php	//	Load Bootstrap JS
			if($bootstrapsource == 1) : ?>
				<script src="<?php echo $root ?>/media/vendor/bootstrap/js/bootstrap-es5.min.js"></script>
			<?php elseif($bootstrapsource == 2) : ?>
				<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
			<?php elseif($bootstrapsource >= 6 && $bootstrapsource <= 14) : ?>
				<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
			<?php elseif($bootstrapsource == 3 || $bootstrapsource == 4) :
				// Same component list the deprecated HTMLHelper::_('bootstrap.framework')
				// enabled internally (removed in J7); the core web assets render in the
				// head scripts block via <jdoc:include type="scripts" />, exactly as before.
				foreach (['alert', 'button', 'carousel', 'collapse', 'dropdown', 'modal', 'offcanvas', 'popover', 'scrollspy', 'tab', 'toast'] as $bsComponent) {
					$wa->useScript('bootstrap.' . $bsComponent);
				}
		endif; ?>

		<?php	//	Add custom code before closing body tag
			if($codebeforebody != null) : ?>
			<?php echo $codebeforebody; // Intentional raw output: Super-Admin custom-code hook ?>
		<?php endif; ?>

	<?php if ($this->countModules('debug')) : ?>
		<jdoc:include type="modules" name="debug" title="Debug" style="none" />
	<?php endif; ?>
</body>
</html>
