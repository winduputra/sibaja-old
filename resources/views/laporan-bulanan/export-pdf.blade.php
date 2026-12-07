<?php
    $formatMoney = function ($value) {
        return 'Rp ' . number_format((float) $value, 2, ',', '.');
    };

    $formatPercentage = function ($value) {
        return number_format((float) $value, 2, ',', '.') . '%';
    };

    $formatInteger = function ($value) {
        return number_format((int) $value, 0, ',', '.');
    };

    $formatCell = function ($value, $type) use ($formatMoney, $formatPercentage, $formatInteger) {
        if ($type === 'money') {
            return $formatMoney($value);
        }

        if ($type === 'percent') {
            return $formatPercentage($value);
        }

        if ($type === 'integer') {
            return $formatInteger($value);
        }

        return e((string) $value);
    };
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $table['title'] }}</title>
    <style>
        @page {
            margin: 18px 16px;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8px;
            color: #1f2937;
            margin: 0;
        }

        h1 {
            font-size: 14px;
            margin: 0 0 4px;
            text-align: center;
            text-transform: uppercase;
        }

        .subtitle {
            font-size: 9px;
            text-align: center;
            margin: 0 0 10px;
            color: #475569;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            display: table-header-group;
        }

        th,
        td {
            border: 1px solid #94a3b8;
            padding: 3px 4px;
            vertical-align: top;
        }

        th {
            background-color: #e8f0fb;
            font-weight: bold;
            text-align: center;
        }

        td.text {
            text-align: left;
        }

        td.number {
            text-align: right;
        }

        td.center {
            text-align: center;
        }

        tr.total td {
            font-weight: bold;
            background-color: #f3f6fb;
        }
    </style>
</head>
<body>
    <h1>{{ $table['title'] }}</h1>
    <p class="subtitle">{{ $table['subtitle'] }}</p>

    <table>
        <thead>
            <tr>
                @foreach ($table['columns'] as $column)
                    <th>{{ $column['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($table['rows'] as $row)
                <tr>
                    @foreach ($table['columns'] as $index => $column)
                        @php
                            $value = $row[$index] ?? null;
                            $class = $column['type'] === 'text' ? 'text' : ($column['type'] === 'integer' && $index === 0 ? 'center' : 'number');
                        @endphp
                        <td class="{{ $class }}">{!! $formatCell($value, $column['type']) !!}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
        @if ($table['totals'] !== null)
            <tfoot>
                <tr class="total">
                    @foreach ($table['columns'] as $index => $column)
                        @php
                            $value = $table['totals'][$index] ?? null;
                            $class = $column['type'] === 'text' ? 'text' : ($column['type'] === 'integer' && $index === 0 ? 'center' : 'number');
                        @endphp
                        <td class="{{ $class }}">{!! $formatCell($value, $column['type']) !!}</td>
                    @endforeach
                </tr>
            </tfoot>
        @endif
    </table>
</body>
</html>
