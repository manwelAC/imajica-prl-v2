<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payslip</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f9f9f9;
        }
        .payslip {
            width: 650px;
            height: 900px;
            margin: 20px auto;
            padding: 20px;
            background: #fff;
            border: 1px solid #ccc;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        .payslip header {
            display: flex;
            justify-content: space-between; 
            align-items: center; 
            padding: 10px; 
        }
        .payslip .logo {
            font-size: 24px;
            font-weight: bold;
            text-transform: uppercase;
            text-align: left !important;
        }
        .payslip .address {
            font-size: 12px;
            color: #007bff;
            text-align: right !important;
        }
        .center-content {
            flex-grow: 1; 
            text-align: center; 
        }
        .payslip .confidential {
            color: #ff0000;
            font-weight: bold;
        }
        .payslip h1 {
            font-size: 18px;
            margin: 0;
        }
        .payslip table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .payslip table, .payslip th, .payslip td {
            border: 1px solid #ccc;
        }
        .payslip th {
            background-color: #B9D7EF;
            padding: 10px;
            text-align: center;
        }
        .payslip td {
            padding: 8px;
            text-align: left;
        }
        .payslip .summary {
            background-color: #f0f0f0;
            font-weight: bold;
        }
        .payslip .net-pay {
            font-size: 18px;
            font-weight: bold;
            background-color: #B9D7EF;
        }
        .payslip .signature {
            margin-top: 20px;
        }
        .payslip .signature p {
            font-size: 12px;
        }
        .payslip .footer {
            font-size: 10px;
            text-align: center;
            color: #000000;
        }
        table.no-border {
            border: none;
            border-collapse: collapse;
        }

        table.no-border td {
            border: none;
        }
        .pay-date, .auth-by {
            text-decoration: underline;
        }
        .net-amount {
            text-align: right !important;
        }
        .p-italic {
            font-style: italic;
        }
    </style>
</head>
<body>
<?php foreach ($payslip_data as $data) {
    $total_income = 0;
    $total_deduction = 0;
?>
<div class="payslip">
    <table class="no-border">
        <tr>
             <?php
            $imagePath = 'https://imajica.intra-code.com/public/upload_images/logo/logs.png';
            $type = pathinfo($imagePath, PATHINFO_EXTENSION);
            $dataPath = file_get_contents($imagePath);
            $base64 = 'data:image/' . $type . ';base64,' . base64_encode($dataPath);
        ?>
            <td><img src="<?php echo $base64; ?>" style="width:250px; height:100px;"></td>
            <td class="address"><?php echo $data["branch"]; ?></td>
        </tr>
    </table>
    <header>
        <div class="center-content">
            <h1>Payslip</h1>
            <p class="pay-date">{{$period}}</p>
        </div>
    </header>

    <table class="no-border">
        <tr>
            <td><strong>NAME:</strong> <?php echo $data["last_name"] . ', ' . $data["first_name"] . ' ' . $data["middle_name"] . ' ' . $data["ext_name"]; ?></td>
        </tr>
        <tr>
            <td><strong>DEPARTMENT:</strong> <?php echo $data["department"]; ?></td>
            <td class="confidential">CONFIDENTIAL</td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th colspan="2">EARNINGS</th>
                <th colspan="2">DEDUCTIONS</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Description</strong></td>
                <td><strong>Amount</strong></td>
                <td><strong>Description</strong></td>
                <td><strong>Amount</strong></td>
            </tr>
            <?php foreach ($data["incomes"] as $inc) {
                if ($inc["amount"] > 0) {
                    $total_income += $inc["amount"]; ?>
                    <tr>
                        <td><?php echo $inc["income_name"]; ?></td>
                        <td><?php echo number_format($inc["amount"], 2); ?></td>
                        <td></td>
                        <td></td>
                    </tr>
            <?php }
            }
            foreach ($data["deductions"] as $ded) {
                if ($ded["amount"] > 0) {
                    $total_deduction += $ded["amount"]; ?>
                    <tr>
                        <td></td>
                        <td></td>
                        <td><?php echo $ded["deduction_name"]; ?></td>
                        <td><?php echo number_format($ded["amount"], 2); ?></td>
                    </tr>
            <?php }
            } ?>
        </tbody>
        <tfoot>
            <tr class="summary">
                <td>Total Earnings</td>
                <td><?php echo number_format($total_income, 2); ?></td>
                <td>Total Deductions</td>
                <td><?php echo number_format($total_deduction, 2); ?></td>
            </tr>
            <tr class="net-pay">
                <td colspan="2">Net Pay</td>
                <td colspan="2" class="net-amount"><?php echo number_format($total_income - $total_deduction, 2); ?></td>
            </tr>
        </tfoot>
    </table>

    <div class="signature">
        <p><strong>Authorized By:</strong> _________________________</p>
        <p class="p-italic">I HEREBY ACKNOWLEDGE to have received the sum specified herein as my full compensation for my service rendered.</p>
        <p><strong>Received By:</strong> _________________________</p>
    </div>

    <footer class="footer">
        <strong class="p-italic">* EMPLOYEE'S COPY</strong><br>
        This is a computer-generated payslip
    </footer>
</div>
<?php } ?>
</body>
</html>
