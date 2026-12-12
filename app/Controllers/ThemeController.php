<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Logger;
use App\Core\Session;
use App\Core\View;
use App\Repositories\ThemeRepository;

/**
 * ThemeController - Theme Settings page (theme_editor.php, Administrator only).
 *
 * Only two settings exist: Background and Button colour.
 *   GET  -> show the form
 *   POST -> action=save  : validate and store both colours
 *           action=reset : restore the default colours
 */
final class ThemeController
{
    public function editor(): void
    {
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = (string) ($_POST['action'] ?? 'save');

            if ($action === 'reset') {
                ThemeRepository::save(ThemeRepository::DEFAULT_BACKGROUND, ThemeRepository::DEFAULT_BUTTON, Auth::id());
                Logger::audit('Theme reset to defaults');
                Session::flash('success', 'Theme reset to the default colors.');
                redirect('theme_editor.php');
            }

            $background = ThemeRepository::validHex($_POST['background_color'] ?? '');
            $button     = ThemeRepository::validHex($_POST['button_color'] ?? '');

            if ($background === null || $button === null) {
                $error = 'Please choose valid colors (for example #087e8b).';
            } else {
                ThemeRepository::save($background, $button, Auth::id());
                Logger::audit('Theme updated', ['background' => $background, 'button' => $button]);
                Session::flash('success', 'Theme saved.');
                redirect('theme_editor.php');
            }
        }

        View::render('theme/editor', [
            'pageTitle' => 'Theme Settings',
            'choices'   => ThemeRepository::choices(),
            'defaults'  => [
                'background_color' => ThemeRepository::DEFAULT_BACKGROUND,
                'button_color'     => ThemeRepository::DEFAULT_BUTTON,
            ],
            'error'     => $error,
            'flash'     => Session::pullFlash(),
        ]);
    }
}
