<?php

namespace MaheshKerai\SupportAssistant\Contracts;

use Illuminate\Http\Request;

interface ResolvesTenant
{
    /**
     * Identify the tenant (school, organisation, workspace) behind a request.
     *
     * Return a stable, non-empty identifier. Return null when the tenant cannot be
     * determined: stored answers are then neither reused nor saved for reuse.
     */
    public function resolve(Request $request): ?string;
}
