<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payslip - {{ $payroll->employee->name }}</title>
    <style>
        body { font-family: 'Arial', sans-serif; font-size: 14px; color: #333; }
        .container { width: 800px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 10px; }
        .header h2 { margin: 0; text-transform: uppercase; }
        .header p { margin: 5px 0; }
        
        .info-section { display: flex; justify-content: space-between; margin-bottom: 20px; }
        .info-box { width: 48%; }
        .info-box table { width: 100%; }
        .info-box td { padding: 4px 0; }
        .label { font-weight: bold; width: 120px; display: inline-block; }

        .salary-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .salary-table th, .salary-table td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        .salary-table th { background-color: #f8f9fa; text-align: right; }
        .salary-table td.amount { text-align: right; }

        .net-pay { background-color: #f1f1f1; font-weight: bold; font-size: 16px; }
        
        .footer { margin-top: 50px; display: flex; justify-content: space-between; text-align: center; }
        .signature { border-top: 1px solid #333; width: 200px; padding-top: 5px; }

        .print-btn { display: block; margin: 20px auto; padding: 10px 20px; background: #007bff; color: #fff; border: none; cursor: pointer; border-radius: 5px; font-size: 16px; }
        .print-btn:hover { background: #0056b3; }

        @media print {
            .print-btn { display: none; }
            .container { border: none; }
        }
    </style>
</head>
<body>

    <button class="print-btn" onclick="window.print()">Print Payslip</button>

    <div class="container">
        <div class="header">
            {{-- Dynamic Logo can be added here --}}
            {{-- <img src="{{ asset('logo.png') }}" height="50"> --}}
            <h2>{{ config('app.name', 'Pharmacy Name') }}</h2>
            <p>Address: Dhaka, Bangladesh</p>
            <p>Phone: +880 1xxx-xxxxxx</p>
            <h3>PAYSLIP</h3>
        </div>

        <div class="info-section">
            <div class="info-box">
                <table>
                    <tr>
                        <td><span class="label">Employee ID:</span> {{ $payroll->employee->id }}</td>
                    </tr>
                    <tr>
                        <td><span class="label">Name:</span> {{ $payroll->employee->name }}</td>
                    </tr>
                    <tr>
                        <td><span class="label">Designation:</span> {{ $payroll->employee->designation ? $payroll->employee->designation->name : 'N/A' }}</td>
                    </tr>
                    <tr>
                        <td><span class="label">Phone:</span> {{ $payroll->employee->phone }}</td>
                    </tr>
                </table>
            </div>
            <div class="info-box">
                <table>
                    <tr>
                        <td><span class="label">Payslip No:</span> #PAY-{{ $payroll->id }}</td>
                    </tr>
                    <tr>
                        <td><span class="label">Salary Month:</span> {{ \Carbon\Carbon::parse($payroll->salary_month)->format('F, Y') }}</td>
                    </tr>
                    <tr>
                        <td><span class="label">Payment Date:</span> {{ $payroll->payment_date ? \Carbon\Carbon::parse($payroll->payment_date)->format('d M, Y') : 'Unpaid' }}</td>
                    </tr>
                    <tr>
                        <td><span class="label">Method:</span> {{ $payroll->payment_method }}</td>
                    </tr>
                </table>
            </div>
        </div>

        <table class="salary-table">
            <thead>
                <tr>
                    <th style="text-align: left;">Description</th>
                    <th>Earnings (BDT)</th>
                    <th>Deductions (BDT)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Basic Salary</td>
                    <td class="amount">{{ number_format($payroll->basic_salary, 2) }}</td>
                    <td class="amount">-</td>
                </tr>
                <tr>
                    <td>Bonus</td>
                    <td class="amount">{{ number_format($payroll->bonus, 2) }}</td>
                    <td class="amount">-</td>
                </tr>
                <tr>
                    <td>Overtime</td>
                    <td class="amount">{{ number_format($payroll->overtime_amount, 2) }}</td>
                    <td class="amount">-</td>
                </tr>
                <tr>
                    <td>Advance Salary</td>
                    <td class="amount">-</td>
                    <td class="amount">{{ number_format($payroll->advance_deduction, 2) }}</td>
                </tr>
                <tr>
                    <td>Fine / Others</td>
                    <td class="amount">-</td>
                    <td class="amount">{{ number_format($payroll->fine_deduction, 2) }}</td>
                </tr>
                
                @php
                    $totalEarnings = $payroll->basic_salary + $payroll->bonus + $payroll->overtime_amount;
                    $totalDeductions = $payroll->advance_deduction + $payroll->fine_deduction;
                @endphp

                <tr style="font-weight: bold; background: #fafafa;">
                    <td>Total</td>
                    <td class="amount">{{ number_format($totalEarnings, 2) }}</td>
                    <td class="amount">{{ number_format($totalDeductions, 2) }}</td>
                </tr>
                
                <tr class="net-pay">
                    <td colspan="2" style="text-align: right;">Net Payable Amount</td>
                    <td class="amount">{{ number_format($payroll->net_salary, 2) }}</td>
                </tr>
            </tbody>
        </table>
        
        <p><strong>Amount in Words:</strong> <span style="text-transform: capitalize;">{{ $payroll->net_salary }} Taka Only.</span></p>

        @if($payroll->note)
        <p><strong>Note:</strong> {{ $payroll->note }}</p>
        @endif

        <div class="footer">
            <div>
                <div class="signature">Employee Signature</div>
            </div>
            <div>
                <div class="signature">Authorized Signature</div>
            </div>
        </div>
    </div>

</body>
</html>