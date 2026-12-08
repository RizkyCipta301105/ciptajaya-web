<?php

namespace App\Http\Requests\Admin;

use App\Models\Expense;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveExpenseRequest extends FormRequest
{
    public const MAX_AMOUNT = 1_000_000_000;

    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        // Admin sering mengetik "150.000" atau "Rp 150.000": ambil angkanya saja.
        $amount = $this->input('amount');
        if (is_string($amount) && preg_match('/^\s*(Rp\.?)?\s*[\d.\s]+\s*$/i', $amount)) {
            $this->merge(['amount' => preg_replace('/\D+/', '', $amount)]);
        }

        if (is_string($this->input('notes'))) {
            $this->merge(['notes' => trim($this->input('notes')) ?: null]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'spent_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'category' => ['required', Rule::in(array_keys(Expense::categoryLabels()))],
            'amount' => ['required', 'integer', 'min:1', 'max:'.self::MAX_AMOUNT],
            'notes' => ['nullable', 'string', 'max:500', Rule::requiredIf($this->input('category') === Expense::CATEGORY_OTHER)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'spent_on.required' => 'Isi tanggal pengeluaran.',
            'spent_on.date_format' => 'Format tanggal tidak dikenali. Pilih tanggal dari kalender.',
            'spent_on.after_or_equal' => 'Tanggal terlalu lama. Pilih tanggal setelah tahun 2000.',
            'spent_on.before_or_equal' => 'Tanggal tidak boleh di masa depan.',
            'category.required' => 'Pilih kategori pengeluaran.',
            'category.in' => 'Kategori tidak dikenali. Pilih salah satu dari daftar.',
            'amount.required' => 'Isi jumlah pengeluaran.',
            'amount.integer' => 'Jumlah harus angka rupiah tanpa koma, misalnya 150000.',
            'amount.min' => 'Jumlah minimal Rp 1.',
            'amount.max' => 'Jumlah maksimal Rp 1.000.000.000 per catatan.',
            'notes.required' => 'Untuk kategori Lainnya, tulis catatan supaya jelas untuk apa.',
            'notes.max' => 'Catatan maksimal 500 karakter.',
        ];
    }
}
