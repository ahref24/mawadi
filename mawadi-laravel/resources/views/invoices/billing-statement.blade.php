<table border="1" cellpadding="2" cellspacing="2" style="page-break-inside:avoid;">
    <thead>
        <tr style="background-color:#00cccc;font-size:1em">
            <th width="282" align="center"><b>MABITAC WATER DISTRICT</b></th>
        </tr>
        <tr align="center">
            <th width="282">BRGY. LIBIS NG NAYON MABITAC, LAGUNA <br> <b>BILLING STATEMENT</b></th>
        </tr>
        <tr align="center" style="border:0px">
            <th width="282"></th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td width="90" align="center" style="background-color:#00cccc;">ACCOUNT NO.</td>
            <td width="90" align="center" style="background-color:#00cccc;">METER NO.</td>
            <td width="98" align="center" style="background-color:#00cccc;">DATE</td>
        </tr>
        <tr>
            <td width="90" align="center">{{ $bill['account_no'] }}</td>
            <td width="90" align="center">{{ $bill['meter_no'] }}</td>
            <td width="98" align="center">{{ $bill['date'] }}</td>
        </tr>
        <tr>
            <td width="90" style="background-color:#00cccc;">NAME</td>
            <td width="190" align="center"><b>{{ $bill['name'] }}</b></td>
        </tr>
        <tr>
            <td width="90" style="background-color:#00cccc;">TYPE</td>
            <td width="190" align="center"><b>{{ $bill['type'] }}</b></td>
        </tr>
        <tr>
            <td width="90" style="background-color:#00cccc;">ADDRESS</td>
            <td width="190" align="center"><b>{{ $bill['address'] }}</b></td>
        </tr>
        <tr>
            <td width="90" style="background-color:#00cccc;">DUE DATE</td>
            <td width="190" align="center"><b>{{ $bill['due_date'] }}</b></td>
        </tr>
        <tr align="center" style="border:0px">
            <th width="282"></th>
        </tr>
        <tr>
            <td width="90" align="center" style="background-color:#00cccc;">PERIOD COVERED</td>
            <td width="90" align="center" style="background-color:#00cccc;">READING</td>
            <td width="98" align="center" style="background-color:#00cccc;">CU.M.</td>
        </tr>
        <tr>
            <td width="50" align="center" style="font-size:7">FROM</td>
            <td width="50" align="center" style="font-size:7">TO</td>
            <td width="50" align="center" style="font-size:7">PREV.</td>
            <td width="50" align="center" style="font-size:7">PRESENT</td>
            <td width="76" align="center" style="font-size:7">USED</td>
        </tr>
        <tr>
            <td width="50" align="center" style="font-size:7">{{ $bill['from_date'] }}</td>
            <td width="50" align="center" style="font-size:7">{{ $bill['to_date'] }}</td>
            <td width="50" align="center" style="font-size:7">{{ $bill['prev_reading'] }}</td>
            <td width="50" align="center" style="font-size:7">{{ $bill['present_reading'] }}</td>
            <td width="76" align="center" style="font-size:7">{{ $bill['used'] }}</td>
        </tr>
        <tr>
            <td width="150" align="right"><b>CURRENT</b></td>
            <td width="130" align="center"><b>{{ $bill['rate'] }}</b></td>
        </tr>
        <tr>
            <td width="150" align="right">SC DISCT 5%</td>
            <td width="130" align="center"><b>{{ $bill['sc_discount'] }}</b></td>
        </tr>
        <tr>
            <td width="150" align="right">FRANCHISE TAX 2%</td>
            <td width="130" align="center">{{ $bill['ft_discount'] }}</td>
        </tr>
        <tr>
            <td width="150" align="right">INST. BAL.</td>
            <td width="130" align="center">{{ $batch ? $bill['installment'] : '-' }}</td>
        </tr>
        @if ($batch)
            <tr>
                <td width="150" align="right">Extra Materials</td>
                <td width="130" align="center">{{ $bill['extra_materials'] }}</td>
            </tr>
        @endif
        <tr>
            <td width="150" align="right">ARREARS</td>
            <td width="130" align="center">{{ $bill['arrears'] }}</td>
        </tr>
        <tr>
            <td width="150" align="right"><b>TOTAL AMMOUNT DUE</b></td>
            <td width="130" align="center"><b>{{ $bill['total_due'] }}</b></td>
        </tr>
        <tr>
            <td width="150" align="right">PENALTY 10%</td>
            <td width="130" align="center">{{ $bill['penalty'] }}</td>
        </tr>
        <tr>
            <td width="150" align="right">TOTAL AMMOUNT AFTER DUE DATE</td>
            <td width="130" align="center"><b>{{ $bill['total_after_due'] }}</b></td>
        </tr>
    </tbody>
</table>
<table>
    <tr>
        <td><br></td>
    </tr>
    <tr style="font-size:1em">
        <td><br>* A PENALTY CHARGE will be added to your current bill if</td>
    </tr>
    <tr style="font-size:1em">
        <td>payment is received after the due Dates.</td>
    </tr>
    <tr style="font-size:1em">
        <td>* MAWADI reserves the right to discontinue service in case the</td>
    </tr>
    <tr style="font-size:1em">
        <td>Customer is in arrears in the payment of bills for two(2)</td>
    </tr>
    <tr style="font-size:1em">
        <td>cummulative months.</td>
    </tr>
    <tr style="font-size:1em">
        <td>*For your billing inquiries and other concerns, you can come to</td>
    </tr>
    <tr style="font-size:1em">
        <td>our business office</td>
    </tr>
    <tr style="font-size:1em;color:red">
        <td><u>Paki dala po ang ating bill. Sa tuwing tayo po ay mag babayad</u></td>
    </tr>
    <tr>
        <td><br><br></td>
    </tr>
</table>
