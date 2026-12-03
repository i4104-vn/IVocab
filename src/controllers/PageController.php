<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Apps\Core\Request;
use App\Apps\Core\Response;
use App\Apps\Engine\Views\View;

final class PageController
{
    public function __construct(private View $views)
    {
    }

    public function browse(Request $request, array $parameters): Response
    {
        return $this->page('pages/browse', 'Khám phá bộ từ · IVocab', 'browse', 'app', ['activeNav' => 'browse']);
    }

    public function library(Request $request, array $parameters): Response
    {
        return $this->page('pages/library', 'Bộ từ của tôi · IVocab', 'library', 'app', ['activeNav' => 'library']);
    }

    public function createPackage(Request $request, array $parameters): Response
    {
        return $this->page('pages/package-form', 'Tạo bộ từ · IVocab', 'package-form', 'app', ['activeNav' => 'library', 'pageMode' => 'create']);
    }

    public function editPackage(Request $request, array $parameters): Response
    {
        return $this->page('pages/package-form', 'Chỉnh sửa bộ từ · IVocab', 'package-form', 'app', [
            'activeNav' => 'library',
            'packageId' => (string) ($parameters['id'] ?? ''),
            'pageMode' => 'edit'
        ]);
    }

    public function words(Request $request, array $parameters): Response
    {
        return $this->page('pages/words', 'Danh sách từ · IVocab', 'words', 'app', [
            'activeNav' => 'library',
            'packageId' => (string) ($parameters['id'] ?? '')
        ]);
    }

    public function session(Request $request, array $parameters): Response
    {
        return $this->page('pages/session', 'Học từ vựng · IVocab', 'session', 'study', [
            'packageId' => (string) ($parameters['id'] ?? '')
        ]);
    }

    public function login(Request $request, array $parameters): Response
    {
        return $this->page('pages/login', 'Đăng nhập · IVocab', 'login', 'auth');
    }

    public function signup(Request $request, array $parameters): Response
    {
        return $this->page('pages/signup', 'Tạo tài khoản · IVocab', 'signup', 'auth');
    }

    private function page(string $template, string $title, string $page, string $layout, array $data = []): Response
    {
        return Response::html($this->views->render($template, array_merge($data, [
            'title' => $title,
            'page' => $page,
            'bodyClass' => $layout === 'study' ? 'study-page' : 'app-page'
        ]), $layout));
    }
}
