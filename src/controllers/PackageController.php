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
    /**
     * Create a new package controller with its service.
     *
     * @param PackageService $packages Service handling package operations.
     */
    public function __construct(private PackageService $packages)
    {
    }

    /**
     * List the authenticated user's vocabulary packages.
     *
     * @param Request $request Incoming request carrying the authenticated user.
     * @param array $parameters Route parameters from the URL.
     * @return Response JSON response with package summaries.
     */
    public function index(Request $request, array $parameters): Response
    {
        return Response::json(['data' => $this->packages->listForUser($this->userId($request))]);
    }

    /**
     * List category names available to the authenticated user.
     *
     * @param Request $request Incoming request carrying the authenticated user.
     * @param array $parameters Route parameters from the URL.
     * @return Response JSON response with category names.
     */
    public function categories(Request $request, array $parameters): Response
    {
        return Response::json(['data' => $this->packages->categoriesForUser($this->userId($request))]);
    }

    /**
     * Search public packages with pagination and category filters.
     *
     * @param Request $request Incoming request with query string filters.
     * @param array $parameters Route parameters from the URL.
     * @return Response JSON response with matching public packages.
     */
    public function explore(Request $request, array $parameters): Response
    {
        // Read and normalize the query string filters.
        $search = InputValidator::text($request->query('q', ''), 120) ?? '';
        $category = InputValidator::text($request->query('category', ''), 100) ?? '';
        $page = filter_var($request->query('page', 1), FILTER_VALIDATE_INT);
        $limit = filter_var($request->query('limit', 25), FILTER_VALIDATE_INT);

        // Return the matching public packages as one page.
        return Response::json(['data' => $this->packages->explore(
            $search,
            $category,
            $page === false ? 1 : $page,
            $limit === false ? 25 : $limit,
            $this->optionalUserId($request)
        )]);
    }

    /**
     * Preview a public package without owning it.
     *
     * @param Request $request Incoming request, optionally authenticated.
     * @param array $parameters Route parameters; expects the package id.
     * @return Response JSON response with the package preview and words.
     */
    public function preview(Request $request, array $parameters): Response
    {
        return Response::json(['data' => $this->packages->preview((string) $parameters['id'], $this->optionalUserId($request))]);
    }

    /**
     * Save a copy of a public package to the user's library.
     *
     * @param Request $request Incoming request carrying the authenticated user.
     * @param array $parameters Route parameters; expects the source package id.
     * @return Response JSON response with the saved copy and created flag.
     */
    public function save(Request $request, array $parameters): Response
    {
        $result = $this->packages->savePublicCopy($this->userId($request), (string) $parameters['id']);
        return Response::json(['data' => $result], $result['created'] ? 201 : 200);
    }

    /**
     * Return study dashboard statistics for a calendar month.
     *
     * @param Request $request Incoming request carrying the authenticated user.
     * @param array $parameters Route parameters from the URL.
     * @return Response JSON response with dashboard statistics.
     */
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

    /**
     * Create a new package from the submitted input.
     *
     * @param Request $request Incoming request with the package fields.
     * @param array $parameters Route parameters from the URL.
     * @return Response JSON response with the created package.
     */
    public function create(Request $request, array $parameters): Response
    {
        $package = $this->packages->create($this->userId($request), $request->allInput());
        return Response::json(['data' => $package->toArray()], 201);
    }

    /**
     * Show one owned package together with its words.
     *
     * @param Request $request Incoming request carrying the authenticated user.
     * @param array $parameters Route parameters; expects the package id.
     * @return Response JSON response with the package details.
     */
    public function show(Request $request, array $parameters): Response
    {
        return Response::json(['data' => $this->packages->show($this->userId($request), (string) $parameters['id'])]);
    }

    /**
     * Update the fields of an owned package.
     *
     * @param Request $request Incoming request with the fields to change.
     * @param array $parameters Route parameters; expects the package id.
     * @return Response JSON response with the updated package.
     */
    public function update(Request $request, array $parameters): Response
    {
        $package = $this->packages->update($this->userId($request), (string) $parameters['id'], $request->allInput());
        return Response::json(['data' => $package->toArray()]);
    }

    /**
     * Delete an owned package and all of its words.
     *
     * @param Request $request Incoming request carrying the authenticated user.
     * @param array $parameters Route parameters; expects the package id.
     * @return Response JSON response confirming the deletion.
     */
    public function delete(Request $request, array $parameters): Response
    {
        $this->packages->delete($this->userId($request), (string) $parameters['id']);
        return Response::json(['data' => ['deleted' => true]]);
    }

    /**
     * Add a new word to an owned package.
     *
     * @param Request $request Incoming request with the word fields.
     * @param array $parameters Route parameters; expects the package id.
     * @return Response JSON response with the created word.
     */
    public function createWord(Request $request, array $parameters): Response
    {
        $word = $this->packages->addWord($this->userId($request), (string) $parameters['id'], $request->allInput());
        return Response::json(['data' => $word->toArray()], 201);
    }

    /**
     * Update the fields of an existing package word.
     *
     * @param Request $request Incoming request with the fields to change.
     * @param array $parameters Route parameters; expects package and word ids.
     * @return Response JSON response with the updated word.
     */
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

    /**
     * Delete a word from an owned package.
     *
     * @param Request $request Incoming request carrying the authenticated user.
     * @param array $parameters Route parameters; expects package and word ids.
     * @return Response JSON response confirming the deletion.
     */
    public function deleteWord(Request $request, array $parameters): Response
    {
        $this->packages->deleteWord($this->userId($request), (string) $parameters['id'], (string) $parameters['wordId']);
        return Response::json(['data' => ['deleted' => true]]);
    }

    /**
     * Get the authenticated user's ID from the request.
     *
     * @param Request $request Incoming request carrying the authenticated user.
     * @return int User ID, or 0 when unauthenticated.
     */
    private function userId(Request $request): int
    {
        $user = $request->attribute('user');
        return $user instanceof User ? (int) $user->id : 0;
    }

    /**
     * Get the authenticated user's ID only when present.
     *
     * @param Request $request Incoming request carrying the authenticated user.
     * @return int|null User ID, or null when unauthenticated.
     */
    private function optionalUserId(Request $request): ?int
    {
        $user = $request->attribute('user');
        return $user instanceof User ? (int) $user->id : null;
    }
}
