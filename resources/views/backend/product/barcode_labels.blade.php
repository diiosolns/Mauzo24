<!DOCTYPE html>
<html>
<head>
    <base href="../">
    <meta charset="utf-8">
    <meta name="author" content="Softnio">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="Cleaning services at your door step.">
    <title>{{ __('Mauzo24') }}</title>
    <link rel="shortcut icon" href="{{ asset('backend/images/favicon.png') }}">

    <style>
        body {
            font-family: Arial, sans-serif;
        }

        .label-sheet {
            display: grid;

            /* 3 columns layout */
            grid-template-columns: repeat(4, 1fr);

            gap: 10px;
            padding: 10px;
        }

        .label {
            border: 0px solid #ddd;
            padding: 5px;
            text-align: left;

            width: 100%;
            height: 50px;

            page-break-inside: avoid;
        }

        .product-name {
            font-size: 10px;
            margin-top: 2px;
        }

        .barcode-text {
            font-size: 9px;
        }

        /*@media print {
            .label {
                border: none;
            }
        }*/

        @media print {

            body {
                margin: 0;
            }

            img {
                image-rendering: pixelated;
            }

        }

    </style>
</head>

<body>

<div class="label-sheet">

@foreach($products as $product)

<div class="label">

    <!-- Barcode -->
    {{-- {!! DNS1D::getBarcodeHTML($product->barcode, 'C128') !!} --}}
    
    <!-- Barcode Image -->
    <img 
        src="data:image/png;base64,{{ DNS1D::getBarcodePNG($product->barcode, 'C128') }}" 
        height="40"
        width="120"
    >

    <!-- Barcode Text -->
    <div class="barcode-text">
         {{ $product->barcode }} - {{ Str::limit($product->name, 25) }}
    </div>

    <!-- Product Name -->
    <!-- <div class="product-name">
        {{ Str::limit($product->name, 25) }}
    </div> -->

</div>

@endforeach

</div>

</body>
</html>