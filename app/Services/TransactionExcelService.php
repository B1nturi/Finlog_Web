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
        $writer = new Writer();
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(self::HEADERS));

        $writer->addNewSheetAndMakeItCurrent();
        $writer->addRow(Row::fromValues(['Valid values for this workbook']));
        $writer->addRow(Row::fromValues(['transaction_type', 'account', 'category', 'contact']));

        $maxRows = max($types->count(), $accounts->count(), $categories->count(), $contacts->count());
        for ($index = 0; $index < $maxRows; $index++) {
            $writer->addRow(Row::fromValues([
                $types[$index]->name ?? '',
                $accounts[$index]->name ?? '',
                $categories[$index]->name ?? '',
                $contacts[$index]->name ?? '',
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