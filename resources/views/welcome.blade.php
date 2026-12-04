<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Document</title>
    <style>
        div{
            border: 2px red solid;
            margin: 3px;
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js" referrerpolicy="origin"></script>
</head>
<body>
    @foreach($message as $item)
        <div>
            <p>{{$item->phone}}</p>
            <p>{!! $item->message !!}</p>
            <a href="{{ asset('message/'.$item->file) }}" > فایل</a>
            <form method="post" action="/delete-message">
                @csrf
                <textarea id="editor" name="content"></textarea>
                <input type="hidden" name="id" value="{{$item->id}}">
                <button>save</button>
            </form>
        </div>
    @endforeach
    <script>
        tinymce.init({
            selector: '#editor',
            directionality: 'rtl',
            language: 'fa',
            height: 400,
            menubar: false,
            plugins: 'lists link image table code fullscreen',
            toolbar: 'undo redo | blocks | bold italic underline | alignright aligncenter alignleft | bullist numlist | link image table | code fullscreen',
        });
    </script>
</body>
</html>
