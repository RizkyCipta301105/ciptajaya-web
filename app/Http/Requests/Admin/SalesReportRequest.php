<?php

namespace App\Http\Requests\Admin;

use App\Services\Reports\ReportPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SalesReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $periods = [...array_keys(ReportPeriod::presetLabels()), ReportPeriod::CUSTOM];

        return [
            'periode' => ['nullable', Rule::in($periods)],
            'dari' => ['exclude_unless:periode,'.ReportPeriod::CUSTOM, 'required', 'date_format:Y-m-d'],
            'sampai' => ['exclude_unless:periode,'.ReportPeriod::CUSTOM, 'required', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || $this->input('periode') !== ReportPeriod::CUSTOM) {
                    return;
                }

                $from = CarbonImmutable::createFromFormat('!Y-m-d', (string) $this->input('dari'));
                $until = CarbonImmutable::createFromFormat('!Y-m-d', (string) $this->input('sampai'));

                if ((int) $from->diffInDays($until) + 1 > ReportPeriod::MAX_CUSTOM_DAYS) {
                    $validator->errors()->add('sampai', 'Rentang tanggal paling panjang '.ReportPeriod::MAX_CUSTOM_DAYS.' hari.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'periode.in' => 'Pilihan periode tidak dikenal.',
            'dari.required' => 'Isi tanggal mulai.',
            'dari.date_format' => 'Format tanggal mulai harus tahun-bulan-tanggal.',
            'sampai.required' => 'Isi tanggal selesai.',
            'sampai.date_format' => 'Format tanggal selesai harus tahun-bulan-tanggal.',
            'sampai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ];
    }

    public function period(): ReportPeriod
    {
        $validated = $this->validated();

        return ReportPeriod::resolve(
            $validated['periode'] ?? ReportPeriod::DEFAULT,
            $validated['dari'] ?? null,
            $validated['sampai'] ?? null,
        );
    }
}
