<!DOCTYPE html>
<html>

<head>
    <title>Exam Result - {{ $result->examinee->full_name }}</title>

    <style>
        @page {
            margin: 15mm;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #000;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
        }

        .header h1 {
            margin: 0 0 10px;
            color: #2c3e50;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }

        .info-table td {
            border: 1px solid #ddd;
            padding: 8px;
        }

        .info-table tr:nth-child(even) {
            background-color: #f2f2f2;
        }

        h2 {
            margin-bottom: 10px;
        }

        .questions-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .questions-table thead {
            display: table-header-group;
        }

        .questions-table th,
        .questions-table td {
            border: 1px solid #ddd;
            padding: 6px;
            text-align: left;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
            font-size: 11px;
        }

        .questions-table th {
            background-color: #2c3e50;
            color: white;
        }

        .question-number {
            width: 5%;
            text-align: center;
        }

        .question-column {
            width: 45%;
        }

        .response-column {
            width: 20%;
        }

        .answer-column {
            width: 20%;
        }

        .result-column {
            width: 10%;
            text-align: center;
        }

        .correct {
            color: green;
            font-weight: bold;
        }

        .incorrect {
            color: red;
            font-weight: bold;
        }
    </style>
</head>

<body>

    <div class="header">
        <h1>Exam Result</h1>
        <p>Generated on: {{ now()->format('F j, Y H:i:s') }}</p>
    </div>

    <table class="info-table">
        <tr>
            <td width="30%"><strong>Examinee ID:</strong></td>
            <td>{{ $result->examinee->id }}</td>
        </tr>
        <tr>
            <td><strong>Name:</strong></td>
            <td>{{ $result->examinee->full_name }}</td>
        </tr>
        <tr>
            <td><strong>Exam:</strong></td>
            <td>{{ $result->exam->title ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td><strong>Unit:</strong></td>
            <td>{{ $result->examinee->unit_description ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td><strong>Total Questions:</strong></td>
            <td>{{ $result->total_questions }}</td>
        </tr>
        <tr>
            <td><strong>Score:</strong></td>
            <td>{{ $result->score }}</td>
        </tr>
        <tr>
            <td><strong>Percentage:</strong></td>
            <td>{{ number_format($result->percentage, 2) }}%</td>
        </tr>
        <tr>
            <td><strong>Rating:</strong></td>
            <td>{{ $result->rating }}</td>
        </tr>
    </table>

    <h2>Question Details</h2>

    <table class="questions-table">
        <thead>
            <tr>
                <th class="question-number">#</th>
                <th class="question-column">Question</th>
                <th class="response-column">Response</th>
                <th class="answer-column">Correct Answer</th>
                <th class="result-column">Result</th>
            </tr>
        </thead>

        <tbody>
            @foreach ($responses as $index => $response)
                <tr>
                    <td class="question-number">
                        {{ $index + 1 }}
                    </td>

                    <td class="question-column">
                        {{ $response->question->question_text }}
                    </td>

                    <td class="response-column">
                        {{ $response->response }}
                    </td>

                    <td class="answer-column">
                        @if (is_array($response->question->correct_answer))
                            {!! implode('<br>', array_map('e', $response->question->correct_answer)) !!}
                        @else
                            {{ $response->question->correct_answer }}
                        @endif
                    </td>

                    <td class="result-column {{ $response->is_correct ? 'correct' : 'incorrect' }}">
                        {{ $response->is_correct ? 'Correct' : 'Incorrect' }}
                    </td>
                </tr>
            @endforeach
            <tr>
                <td colspan="5" style="text-align: center; font-style: italic; color: #888;">
                    End of Question Details
                </td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        <p>
            Generated and Approved by:
        </p>

        <p style="margin-top: 30px;">

            <strong><u>{{ auth()->user()->full_name ?? 'JOEDHEL LLOYD E OBORDO' }}</u></strong><br>
            Police Captain<br>
            Instructor, ComProgC
        </p>
    </div>

</body>

</html>
