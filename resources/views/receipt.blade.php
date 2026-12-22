@php($brand=$data['brand']??[])
<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Receipt {{ $receipt->number }}</title><style>body{font:16px/1.7 system-ui;max-width:640px;margin:5% auto;padding:26px;color:#212623}header{border-top:7px solid {{ $brand['accent']??'#fc6035' }};padding:24px 0}dt{color:#555}dd{margin:0 0 16px;overflow-wrap:anywhere}strong{font-size:28px}footer{border-top:1px solid #ddd;padding-top:22px}</style>
<header>@if(!empty($brand['name']))<strong>{{ $brand['name'] }}</strong><br>@endif
Collected by {{ $p->merchant }}<h1>Payment receipt</h1>{{ $receipt->number }} · {{ $receipt->issued_at->format('Y-m-d H:i') }} UTC</header>
<strong>{{ $p->currency }} {{ number_format($p->amount_minor/100,2) }} paid</strong>
<dl><dt>Member</dt><dd>{{ $data['name'] }} · {{ $data['member'] }}</dd>
<dt>Membership</dt><dd>{{ $data['plan'] }}</dd><dt>Payment method</dt><dd>{{ ucfirst($p->provider) }}</dd><dt>Reference</dt><dd>{{ $p->reference }}</dd></dl>
<footer>@if(!empty($brand['receipt_note']))<p>{{ $brand['receipt_note'] }}</p>@endif
<p>{{ implode(' · ',array_filter([$brand['address']??null,$brand['phone']??null,$brand['support_email']??null,$brand['website']??null])) }}</p>This receipt records the original collection. Later refunds appear separately in payment history.</footer></html>
