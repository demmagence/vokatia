<x-error-page code="403" title="Akses Ditolak" :message="$exception->getMessage() ?: 'Anda tidak memiliki izin untuk membuka halaman ini.'" />
