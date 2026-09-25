<?php

namespace App\Services;

use DateTimeInterface;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;

class TransactionExcelService
{
    public const HEADERS = [
        'transaction_type',
        'account',
        'to_account',
        'category',
        'contact',
        'amount',
        'transaction_date',
        'notes',
    ];

    public function write(string $path, iterable $transactions): void
    {
        $writer = new Writer();
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(self::HEADERS));

        foreach ($transactions as $transaction) {
            $writer->addRow(Row::fromValues([
                $transaction->transactionType?->name,
                $transaction->account?->name,
                $transaction->toAccount?->name,
                $transaction->category?->name,
                $transaction->contact?->name,
                (float) $transaction->amount,
                $transaction->transaction_date?->format('Y-m-d'),
                $transaction->notes,
            ]));
        }

        $writer->close();
    }

    public function writeTemplate(string $path, iterable $accounts, iterable $categories, iterable $contacts, iterable $types): void
    {
        $accountsList = collect($accounts)->values();
        $categoriesList = collect($categories)->values();
        $expenseCategories = $categoriesList->where('type', 'Expense')->values();
        $incomeCategories = $categoriesList->where('type', 'Income')->values();
        $contactsList = collect($contacts)->values();
        $typesList = collect($types)->values();

        $writer = new Writer();
        $writer->openToFile($path);

        // Sheet 1: Transactions (Clean sheet for import)
        $writer->addRow(Row::fromValues(self::HEADERS));

        // Sheet 2: Reference & Instructions
        $writer->addNewSheetAndMakeItCurrent();

        // Title
        $writer->addRow(Row::fromValues(['=== FINLOG TRANSACTION IMPORT REFERENCE & USER GUIDE ===']));
        $writer->addRow(Row::fromValues(['']));

        // Section 1: Instructions
        $writer->addRow(Row::fromValues(['[1] INSTRUCTIONS & GUIDELINES']));
        $writer->addRow(Row::fromValues(['- Enter all transactions to import into Sheet 1.']));
        $writer->addRow(Row::fromValues(['- Required columns for every transaction: transaction_type, account, amount, transaction_date.']));
        $writer->addRow(Row::fromValues(['- Date format: YYYY-MM-DD (e.g. ' . date('Y-m-d') . ').']));
        $writer->addRow(Row::fromValues(['- Amount: Positive decimal number without currency symbols (e.g. 150.00).']));
        $writer->addRow(Row::fromValues(['- Column headers in Sheet 1 must match the original header names in lowercase.']));
        $writer->addRow(Row::fromValues(['']));

        // Section 2: Transaction Types & Column Rules
        $writer->addRow(Row::fromValues(['[2] TRANSACTION TYPE RULES & APPLICABLE COLUMNS']));
        $writer->addRow(Row::fromValues(['transaction_type', 'account', 'to_account', 'category', 'contact', 'Description & Behavior']));
        $writer->addRow(Row::fromValues(['Expense', 'Required (Paid from)', '(Leave empty)', 'Expense Category only', '(Leave empty)', 'Money spent. Deducts amount from the account balance.']));
        $writer->addRow(Row::fromValues(['Income', 'Required (Deposited to)', '(Leave empty)', 'Income Category only', '(Leave empty)', 'Money received. Adds amount to the account balance.']));
        $writer->addRow(Row::fromValues(['Transfer', 'Required (Source account)', 'Required (Destination)', '(Leave empty)', '(Leave empty)', 'Transfer between accounts. to_account must differ from account.']));
        $writer->addRow(Row::fromValues(['Borrow', 'Required (Deposited to)', '(Leave empty)', '(Leave empty)', 'Optional (Lender)', 'Money borrowed. Increases your account balance.']));
        $writer->addRow(Row::fromValues(['Lend', 'Required (Paid from)', '(Leave empty)', '(Leave empty)', 'Optional (Borrower)', 'Money lent out. Deducts amount from your account.']));
        $writer->addRow(Row::fromValues(['Repay', 'Required (Paid from)', '(Leave empty)', '(Leave empty)', 'Optional (Lender)', 'Repaying a debt. Deducts amount from your account.']));
        $writer->addRow(Row::fromValues(['Collect', 'Required (Deposited to)', '(Leave empty)', '(Leave empty)', 'Optional (Borrower)', 'Collecting debt owed to you. Adds amount to your account.']));
        $writer->addRow(Row::fromValues(['']));

        // Section 3: Sample Rows
        $writer->addRow(Row::fromValues(['[3] SAMPLE ROWS (Reference examples for Sheet 1)']));
        $writer->addRow(Row::fromValues(self::HEADERS));

        $sampleAccount = $accountsList->first()?->name ?? 'Cash';
        $sampleExpCat = $expenseCategories->first()?->name ?? 'Food';
        $sampleIncCat = $incomeCategories->first()?->name ?? 'Salary';
        $sampleContact = $contactsList->first()?->name ?? 'John Doe';
        $today = date('Y-m-d');

        $writer->addRow(Row::fromValues(['Expense', $sampleAccount, '', $sampleExpCat, '', '45.00', $today, 'Grocery shopping']));
        $writer->addRow(Row::fromValues(['Income', $sampleAccount, '', $sampleIncCat, '', '2500.00', $today, 'Monthly salary']));
        if ($accountsList->count() >= 2) {
            $writer->addRow(Row::fromValues(['Transfer', $accountsList[0]->name, $accountsList[1]->name, '', '', '100.00', $today, 'ATM cash withdrawal']));
        }
        $writer->addRow(Row::fromValues(['Borrow', $sampleAccount, '', '', $sampleContact, '200.00', $today, 'Emergency loan from friend']));
        $writer->addRow(Row::fromValues(['']));

        // Section 4: Available Reference Values
        $writer->addRow(Row::fromValues(['[4] YOUR AVAILABLE VALUES (Exact names to enter in Sheet 1)']));
        $writer->addRow(Row::fromValues([
            'transaction_type',
            'account / to_account',
            'category (Expense only)',
            'category (Income only)',
            'contact',
        ]));

        $maxRows = max(
            $typesList->count(),
            $accountsList->count(),
            $expenseCategories->count(),
            $incomeCategories->count(),
            $contactsList->count()
        );

        for ($index = 0; $index < $maxRows; $index++) {
            $writer->addRow(Row::fromValues([
                $typesList[$index]->name ?? '',
                $accountsList[$index]->name ?? '',
                $expenseCategories[$index]->name ?? '',
                $incomeCategories[$index]->name ?? '',
                $contactsList[$index]->name ?? '',
            ]));
        }

        $writer->close();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function rows(string $path): array
    {
        $reader = new Reader();
        $reader->open($path);
        $rows = [];
        $isHeader = true;

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $values = array_map(function ($cell) {
                    $value = $cell->getValue();
                    return $value instanceof DateTimeInterface ? $value->format('Y-m-d') : $value;
                }, $row->getCells());

                if ($isHeader) {
                    $isHeader = false;
                    continue;
                }

                if (count(array_filter($values, fn ($value) => $value !== null && trim((string) $value) !== '')) === 0) {
                    continue;
                }

                $rows[] = array_combine(self::HEADERS, array_pad(array_slice($values, 0, count(self::HEADERS)), count(self::HEADERS), null));
            }
            break;
        }

        $reader->close();

        return $rows;
    }
}