<?php

namespace App\Modules\Transfer\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Transfer\Models\QuestionImport;
use App\Modules\Transfer\Parsers\XlsxQuestionImportParser;
use App\Modules\Transfer\Services\QuestionImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Thin Teacher controller for CSV template download, upload preview, and atomic import commit (FR-06).
 */
final class QuestionImportController extends Controller
{
    public function __construct(
        private readonly QuestionImportService $importService,
    ) {}

    public function index(Request $request): View
    {
        $previewToken = $request->query('preview');
        $preview = null;

        if (filled($previewToken)) {
            $preview = QuestionImport::query()
                ->where('preview_token', $previewToken)
                ->where('uploaded_by', $request->user()->id)
                ->first();
        }

        $recentImports = QuestionImport::query()
            ->where('uploaded_by', $request->user()->id)
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return view('teacher.questions.import', [
            'preview' => $preview,
            'recentImports' => $recentImports,
            'xlsxSupported' => XlsxQuestionImportParser::isSupported(),
        ]);
    }

    public function template(): StreamedResponse
    {
        return $this->importService->streamTemplateCsv();
    }

    public function preview(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120'],
        ]);

        $import = $this->importService->previewUpload(
            $request->user(),
            $request->file('file'),
            $request->ip()
        );

        return redirect()->route('teacher.questions.import', ['preview' => $import->preview_token]);
    }

    public function commit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'preview_token' => ['required', 'string'],
        ]);

        $committed = $this->importService->commitPreview(
            $request->user(),
            (string) $validated['preview_token'],
            $request->ip()
        );

        return redirect()->route('teacher.questions.import', ['preview' => $committed->preview_token])
            ->with('status', "Imported {$committed->imported_rows} valid questions into your Question Bank.");
    }
}
