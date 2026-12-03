<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Apps\Core\Request;
use App\Apps\Core\Response;
use App\Apps\Engine\Views\View;

final class PageController
{
    /**
     * Create a new page controller with a view renderer.
     *
     * @param View $views Template renderer used to build pages.
     */
    public function __construct(private View $views)
    {
    }

    /**
     * Render the public package browse page.
     *
     * @param Request $request Incoming HTTP request.
     * @param array $parameters Route parameters from the URL.
     * @return Response HTML response for the browse page.
     */
    public function browse(Request $request, array $parameters): Response
    {
        return $this->page('pages/browse', 'Khám phá bộ từ · IVocab', 'browse', 'app', ['activeNav' => 'browse']);
    }

    /**
     * Render the user's package library page.
     *
     * @param Request $request Incoming HTTP request.
     * @param array $parameters Route parameters from the URL.
     * @return Response HTML response for the library page.
     */
    public function library(Request $request, array $parameters): Response
    {
        return $this->page('pages/library', 'Bộ từ của tôi · IVocab', 'library', 'app', ['activeNav' => 'library']);
    }

    /**
     * Render the create-package form page.
     *
     * @param Request $request Incoming HTTP request.
     * @param array $parameters Route parameters from the URL.
     * @return Response HTML response for the package form.
     */
    public function createPackage(Request $request, array $parameters): Response
    {
        return $this->page('pages/package-form', 'Tạo bộ từ · IVocab', 'package-form', 'app', ['activeNav' => 'library', 'pageMode' => 'create']);
    }

    /**
     * Render the edit-package form for a given package.
     *
     * @param Request $request Incoming HTTP request.
     * @param array $parameters Route parameters; expects the package id.
     * @return Response HTML response for the package form.
     */
    public function editPackage(Request $request, array $parameters): Response
    {
        return $this->page('pages/package-form', 'Chỉnh sửa bộ từ · IVocab', 'package-form', 'app', [
            'activeNav' => 'library',
            'packageId' => (string) ($parameters['id'] ?? ''),
            'pageMode' => 'edit'
        ]);
    }

    /**
     * Render the word list page for a package.
     *
     * @param Request $request Incoming HTTP request.
     * @param array $parameters Route parameters; expects the package id.
     * @return Response HTML response for the words page.
     */
    public function words(Request $request, array $parameters): Response
    {
        return $this->page('pages/words', 'Danh sách từ · IVocab', 'words', 'app', [
            'activeNav' => 'library',
            'packageId' => (string) ($parameters['id'] ?? '')
        ]);
    }

    /**
     * Render the study session page for a package.
     *
     * @param Request $request Incoming HTTP request.
     * @param array $parameters Route parameters; expects the package id.
     * @return Response HTML response for the session page.
     */
    public function session(Request $request, array $parameters): Response
    {
        $packageId = (string) ($parameters['id'] ?? '');
        if ($packageId === '') {
            return Response::redirect('/thu-vien');
        }

        return $this->page('pages/session', 'Học từ vựng · IVocab', 'session', 'study', [
            'packageId' => $packageId
        ]);
    }

    /**
     * Render the login page.
     *
     * @param Request $request Incoming HTTP request.
     * @param array $parameters Route parameters from the URL.
     * @return Response HTML response for the login page.
     */
    public function login(Request $request, array $parameters): Response
    {
        return $this->page('pages/login', 'Đăng nhập · IVocab', 'login', 'auth');
    }

    /**
     * Render the signup page.
     *
     * @param Request $request Incoming HTTP request.
     * @param array $parameters Route parameters from the URL.
     * @return Response HTML response for the signup page.
     */
    public function signup(Request $request, array $parameters): Response
    {
        return $this->page('pages/signup', 'Tạo tài khoản · IVocab', 'signup', 'auth');
    }

    /**
     * Render a template with layout and wrap it in an HTML response.
     *
     * @param string $template Template path relative to the pages directory.
     * @param string $title Page title shown in the browser tab.
     * @param string $page Page identifier consumed by the layout.
     * @param string $layout Layout name (app, auth, or study).
     * @param array $data Extra variables passed to the template.
     * @return Response HTML response containing the rendered page.
     */
    private function page(string $template, string $title, string $page, string $layout, array $data = []): Response
    {
        return Response::html($this->views->render($template, array_merge($data, [
            'title' => $title,
            'page' => $page,
            'bodyClass' => $layout === 'study' ? 'study-page' : 'app-page'
        ]), $layout));
    }
}
