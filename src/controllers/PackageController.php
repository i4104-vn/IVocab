<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Apps\Core\Request;
use App\Apps\Core\Response;
use App\Models\User;
use App\Services\PackageService;
use App\Utils\InputValidator;

final class PackageController
{
    public function __construct(private PackageService $packages)
    {
    }

    public function index(Request $request, array $parameters): Response
    {
        return Response::json(['data' => $this->packages->listForUser($this->userId($request))]);
    }

    public function categories(Request $request, array $parameters): Response
    {
        return Response::json(['data' => $this->packages->categoriesForUser($this->userId($request))]);
    }

    public function explore(Request $request, array $parameters): Response
    {
        $search = InputValidator::text($request->query('q', ''), 120) ?? '';
        $category = InputValidator::text($request->query('category', ''), 100) ?? '';
        $page = filter_var($request->query('page', 1), FILTER_VALIDATE_INT);
        $limit = filter_var($request->query('limit', 25), FILTER_VALIDATE_INT);

        return Response::json(['data' => $this->packages->explore(
            $search,
            $category,
            $page === false ? 1 : $page,
            $limit === false ? 25 : $limit,
            $this->optionalUserId($request)
        )]);
    }

    public function preview(Request $request, array $parameters): Response
    {
        return Response::json(['data' => $this->packages->preview((string) $parameters['id'], $this->optionalUserId($request))]);
    }

    public function save(Request $request, array $parameters): Response
    {
        $result = $this->packages->savePublicCopy($this->userId($request), (string) $parameters['id']);
        return Response::json(['data' => $result], $result['created'] ? 201 : 200);
    }

    public function dashboard(Request $request, array $parameters): Response
    {
        $month = (string) $request->query('month', date('Y-m'));
        $parsed = preg_match('/^\d{4}-\d{2}$/D', $month) ? \DateTimeImmutable::createFromFormat('!Y-m', $month) : false;

        if ($parsed === false || $parsed->format('Y-m') !== $month) {
            $parsed = new \DateTimeImmutable('first day of this month');
        }

        $start = $parsed->format('Y-m-01');
        $end = $parsed->modify('last day of this month')->format('Y-m-d');
        return Response::json(['data' => $this->packages->dashboard($this->userId($request), $start, $end)]);
    }

    public function create(Request $request, array $parameters): Response
    {
        $package = $this->packages->create($this->userId($request), $request->allInput());
        return Response::json(['data' => $package->toArray()], 201);
    }

    public function show(Request $request, array $parameters): Response
    {
        return Response::json(['data' => $this->packages->show($this->userId($request), (string) $parameters['id'])]);
    }

    public function update(Request $request, array $parameters): Response
    {
        $package = $this->packages->update($this->userId($request), (string) $parameters['id'], $request->allInput());
        return Response::json(['data' => $package->toArray()]);
    }

    public function delete(Request $request, array $parameters): Response
    {
        $this->packages->delete($this->userId($request), (string) $parameters['id']);
        return Response::json(['data' => ['deleted' => true]]);
    }

    public function createWord(Request $request, array $parameters): Response
    {
        $word = $this->packages->addWord($this->userId($request), (string) $parameters['id'], $request->allInput());
        return Response::json(['data' => $word->toArray()], 201);
    }

    public function updateWord(Request $request, array $parameters): Response
    {
        $word = $this->packages->updateWord(
            $this->userId($request),
            (string) $parameters['id'],
            (string) $parameters['wordId'],
            $request->allInput()
        );

        return Response::json(['data' => $word->toArray()]);
    }

    public function deleteWord(Request $request, array $parameters): Response
    {
        $this->packages->deleteWord($this->userId($request), (string) $parameters['id'], (string) $parameters['wordId']);
        return Response::json(['data' => ['deleted' => true]]);
    }

    private function userId(Request $request): int
    {
        $user = $request->attribute('user');
        return $user instanceof User ? (int) $user->id : 0;
    }

    private function optionalUserId(Request $request): ?int
    {
        $user = $request->attribute('user');
        return $user instanceof User ? (int) $user->id : null;
    }
}
