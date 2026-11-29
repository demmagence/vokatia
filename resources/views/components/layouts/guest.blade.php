@props(['title' => null])

<!DOCTYPE html>
<html lang="id">
<head>
    <x-head :title="$title" />
</head>
<body class="min-h-dvh bg-gradient-to-br from-brand-50 via-white to-sky-50">
    {{ $slot }}
</body>
</html>
