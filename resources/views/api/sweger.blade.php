<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">

    <title>API Documentation - PembukuanLaser</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #0b1120;
            color: white;
            overflow: hidden;
        }

        .header {
            min-height: 65px;
            padding: 12px 24px;
            background: #111827;
            color: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .back-btn {
            background: #374151;
            color: white;
            padding: 9px 14px;
            text-decoration: none;
            border-radius: 7px;
            font-size: 13px;
        }

        .back-btn:hover {
            background: #4b5563;
        }

        .env-badge {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            background: {{ $environment === 'local' ? '#16a34a' : '#d97706' }};
            color: white;
        }

        .group-badge {
            background: #312e81;
            color: #c7d2fe;
            border-radius: 6px;
            padding: 7px 12px;
            font-size: 12px;
        }

        .logout-btn {
            background: #dc2626;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 10px 18px;
            cursor: pointer;
        }

        #app {
            height: calc(100vh - 65px);
            min-width: 0;
            max-width: 100vw;
            overflow: auto;
            scrollbar-width: none;
            -ms-overflow-style: none;
            background: white;
        }

        #app::-webkit-scrollbar,
        #app *::-webkit-scrollbar {
            width: 0;
            height: 0;
            display: none;
        }

        .loading,
        .error {
            padding: 50px 24px;
            text-align: center;
            color: #334155;
        }

        .error {
            color: #dc2626;
        }

        @media (max-width: 768px) {
            .header {
                padding: 12px;
            }

            .header-left {
                gap: 8px;
            }

            .header-left strong {
                font-size: 12px;
            }

            .env-badge,
            .group-badge {
                font-size: 10px;
            }

            #app {
                height: calc(100vh - 100px);
            }
        }


        .t-doc__sidebar {
            padding-bottom: 55px !important;
        }
    </style>
</head>

<body>

    <div class="header">

        <div class="header-left">

            <a href="{{ route('docs.panel') }}" class="back-btn">
                &larr; Overview
            </a>

            <strong>PembukuanLaser API Documentation</strong>

            <span class="env-badge">
                {{ strtoupper($environment) }}
                -
                {{ $environment === 'local' ? 'FULL ACCESS' : 'GET ONLY' }}
            </span>

            @if ($selectedGroup)
                <span class="group-badge">
                    {{ $selectedGroup['title'] }}
                </span>
            @else
                <span class="group-badge">
                    All API
                </span>
            @endif

        </div>

        <form action="{{ route('docs.logout') }}" method="POST">
            @csrf
            <button type="submit" class="logout-btn">Logout</button>
        </form>

    </div>

    <div id="app">
        <div class="loading">Memuat dokumentasi API...</div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/@scalar/api-reference"></script>

    <script>
        const trialToken = @json($token);

        // null = tampilkan semua endpoint
        const allowedEndpoints = @json($allowedEndpoints);

        const openApiUrl = @json(url('/docs/api.json'));

        const sidebarCollator = new Intl.Collator('id-ID', {
            sensitivity: 'base',
            numeric: true
        });

        function sortOpenApiForSidebar(spec) {
            if (Array.isArray(spec.tags)) {
                spec.tags.sort((left, right) => sidebarCollator.compare(
                    left['x-displayName'] || left.name || '',
                    right['x-displayName'] || right.name || ''
                ));
            }

            const sortedPaths = {};

            Object.entries(spec.paths || {})
                .sort(([leftPath], [rightPath]) =>
                    sidebarCollator.compare(leftPath, rightPath)
                )
                .forEach(([path, pathItem]) => {
                    const sortedPathItem = {};

                    // Metadata tetap dipertahankan sebelum operasi HTTP.
                    Object.entries(pathItem)
                        .filter(([key]) => ![
                            'get', 'post', 'put', 'patch', 'delete',
                            'head', 'options', 'trace'
                        ].includes(key.toLowerCase()))
                        .forEach(([key, value]) => {
                            sortedPathItem[key] = value;
                        });

                    Object.entries(pathItem)
                        .filter(([key]) => [
                            'get', 'post', 'put', 'patch', 'delete',
                            'head', 'options', 'trace'
                        ].includes(key.toLowerCase()))
                        .sort(([, leftOperation], [, rightOperation]) => {
                            const leftLabel = leftOperation?.summary ||
                                leftOperation?.operationId ||
                                '';
                            const rightLabel = rightOperation?.summary ||
                                rightOperation?.operationId ||
                                '';

                            return sidebarCollator.compare(
                                leftLabel,
                                rightLabel
                            );
                        })
                        .forEach(([method, operation]) => {
                            sortedPathItem[method] = operation;
                        });

                    sortedPaths[path] = sortedPathItem;
                });

            spec.paths = sortedPaths;

            return spec;
        }

        /**
         * Jadikan daftar endpoint di sidebar sebagai accordion.
         * Scalar merender sidebar secara dinamis, sehingga event delegation
         * dipakai agar tetap berjalan setelah komponen selesai di-mount.
         */
        let syncingSidebar = false;

        function closeOtherSidebarGroups(activeGroup) {
            if (syncingSidebar) {
                return;
            }

            const expandedGroups = document.querySelectorAll(
                '#app [data-sidebar-id] button[aria-expanded="true"]'
            );

            syncingSidebar = true;

            expandedGroups.forEach(toggle => {
                const group = toggle.closest('[data-sidebar-id]');

                if (
                    group &&
                    group !== activeGroup &&
                    !group.contains(activeGroup) &&
                    !activeGroup?.contains(group)
                ) {
                    toggle.click();
                }
            });

            syncingSidebar = false;
        }

        function attachRequestBodyResizers() {
            document.querySelectorAll('#app .cm-editor').forEach(editor => {
                const editableContent = editor.querySelector(
                    '.cm-content[contenteditable="true"]'
                );

                if (!editableContent || editor.querySelector(
                    '.request-body-resize-handle'
                )) {
                    return;
                }

                const handle = document.createElement('div');
                handle.className = 'request-body-resize-handle';
                handle.title = 'Tarik untuk mengubah tinggi editor';
                editor.appendChild(handle);

                handle.addEventListener('pointerdown', event => {
                    event.preventDefault();
                    event.stopPropagation();

                    const startY = event.clientY;
                    const startHeight = editor.getBoundingClientRect().height;
                    const minHeight = 140;
                    const maxHeight = Math.floor(window.innerHeight * 0.8);

                    handle.setPointerCapture?.(event.pointerId);

                    const resize = moveEvent => {
                        const nextHeight = Math.max(
                            minHeight,
                            Math.min(
                                maxHeight,
                                startHeight + moveEvent.clientY - startY
                            )
                        );

                        editor.style.setProperty(
                            'height',
                            `${nextHeight}px`,
                            'important'
                        );
                    };

                    const stopResize = () => {
                        handle.removeEventListener('pointermove', resize);
                        handle.removeEventListener('pointerup', stopResize);
                        handle.removeEventListener('pointercancel', stopResize);
                    };

                    handle.addEventListener('pointermove', resize);
                    handle.addEventListener('pointerup', stopResize);
                    handle.addEventListener('pointercancel', stopResize);
                });
            });
        }

        document.addEventListener('click', event => {
            if (syncingSidebar) {
                return;
            }

            const clickedElement = event.target instanceof Element ?
                event.target :
                null;

            const activeGroup = clickedElement?.closest(
                '#app [data-sidebar-id]'
            );

            if (!activeGroup) {
                return;
            }

            // Tunggu state open/close Scalar berubah terlebih dahulu.
            window.setTimeout(() => {
                closeOtherSidebarGroups(activeGroup);
            }, 0);
        }, true);

        async function loadApiDocumentation() {
            const container = document.getElementById('app');

            try {
                /*
                |--------------------------------------------
                | AMBIL OPENAPI JSON DARI SCRAMBLE
                |--------------------------------------------
                */

                const response = await fetch(openApiUrl, {
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json'
                    },
                    cache: 'no-store'
                });

                if (!response.ok) {
                    throw new Error(
                        'Gagal mengambil OpenAPI JSON. HTTP ' + response.status
                    );
                }

                const spec = await response.json();

                /*
                |--------------------------------------------
                | FILTER BERDASARKAN METHOD DAN PATH
                |--------------------------------------------
                */

                if (allowedEndpoints !== null) {

                    const allowed = new Set(
                        allowedEndpoints.map(endpoint =>
                            endpoint.method.toLowerCase() +
                            ' ' +
                            endpoint.path.replace(/\/+$/, '')
                        )
                    );

                    const filteredPaths = {};

                    for (const [path, pathItem] of Object.entries(spec.paths || {})) {

                        const normalizedPath =
                            '/' + path.replace(/^\/+|\/+$/g, '');

                        const filteredItem = {};

                        for (const [key, value] of Object.entries(pathItem)) {

                            const method = key.toLowerCase();

                            const isHttpMethod = [
                                'get', 'post', 'put',
                                'patch', 'delete',
                                'head', 'options', 'trace'
                            ].includes(method);

                            if (!isHttpMethod) {
                                // Simpan metadata seperti parameters, summary, servers
                                filteredItem[key] = value;
                                continue;
                            }

                            const matches = [
                                normalizedPath,
                                normalizedPath.startsWith('/api/') ?
                                normalizedPath :
                                '/api' + normalizedPath
                            ];

                            const exists = matches.some(candidate =>
                                allowed.has(method + ' ' + candidate)
                            );

                            if (exists) {
                                filteredItem[key] = value;
                            }
                        }

                        const hasOperations = Object.keys(filteredItem).some(
                            key => [
                                'get', 'post', 'put',
                                'patch', 'delete',
                                'head', 'options', 'trace'
                            ].includes(key.toLowerCase())
                        );

                        if (hasOperations) {
                            filteredPaths[path] = filteredItem;
                        }
                    }

                    spec.paths = filteredPaths;

                    // Sembunyikan tag kosong.
                    if (Array.isArray(spec.tags)) {

                        const usedTags = new Set();

                        Object.values(spec.paths).forEach(pathItem => {
                            Object.values(pathItem).forEach(operation => {
                                if (
                                    operation &&
                                    typeof operation === 'object' &&
                                    Array.isArray(operation.tags)
                                ) {
                                    operation.tags.forEach(tag => usedTags.add(tag));
                                }
                            });
                        });

                        spec.tags = spec.tags.filter(tag =>
                            usedTags.has(tag.name)
                        );
                    }
                }

                // Pastikan urutan sidebar Scalar selalu A-Z.
                sortOpenApiForSidebar(spec);

                /*
                |--------------------------------------------
                | VALIDASI HASIL FILTER
                |--------------------------------------------
                */

                if (Object.keys(spec.paths || {}).length === 0) {
                    container.innerHTML = `
                        <div class="error">
                            Tidak ada endpoint dalam kelompok ini
                            pada dokumen OpenAPI.
                            <p>Periksa apakah endpoint sudah masuk
                            ke /docs/api.json.</p>
                        </div>
                    `;
                    return;
                }

                /*
                |--------------------------------------------
                | RENDER SCALAR
                |--------------------------------------------
                */

                container.innerHTML = '';

                Scalar.createApiReference('#app', {

                    content: JSON.stringify(spec),

                    theme: 'default',

                    hideModels: true,

                    // Padatkan tipografi dokumentasi tanpa mengubah isi OpenAPI.
                    customCss: `
                        .scalar-api-reference,
                        .scalar-api-reference * {
                            scrollbar-width: none;
                            -ms-overflow-style: none;
                        }

                        .scalar-api-reference::-webkit-scrollbar,
                        .scalar-api-reference *::-webkit-scrollbar {
                            width: 0;
                            height: 0;
                            display: none;
                        }

                        .scalar-api-reference {
                            min-width: 0;
                            max-width: 100%;
                        }

                        .scalar-api-reference {
                            --scalar-font: Arial, sans-serif;
                            --scalar-line-height: 1.45;
                        }

                        .scalar-api-reference :where(
                            p, li, td, th, label, button,
                            input, select, textarea, summary
                        ) {
                            font-size: 0.875rem;
                        }

                        .scalar-api-reference :where(h1, h2, h3, h4) {
                            line-height: 1.25;
                        }

                        .scalar-api-reference h1 {
                            font-size: 1.5rem;
                        }

                        .scalar-api-reference h2 {
                            font-size: 1.25rem;
                        }

                        .scalar-api-reference h3 {
                            font-size: 1.0625rem;
                        }

                        .scalar-api-reference :where(pre, code) {
                            font-size: 0.75rem;
                        }

                        /* Editor Request Body dapat diubah tingginya secara vertikal. */
                        .scalar-api-reference .cm-editor {
                            height: 260px !important;
                            min-height: 140px !important;
                            max-height: 80vh !important;
                            pointer-events: auto !important;
                            overflow: hidden !important;
                            position: relative !important;
                        }

                        .scalar-api-reference .request-body-resize-handle {
                            position: absolute;
                            z-index: 20;
                            right: 0;
                            bottom: 0;
                            left: 0;
                            height: 12px;
                            cursor: ns-resize;
                            touch-action: none;
                            background: linear-gradient(
                                to bottom,
                                transparent 0%,
                                rgba(148, 163, 184, 0.45) 100%
                            );
                        }

                        .scalar-api-reference .request-body-resize-handle:hover {
                            background: rgba(59, 130, 246, 0.45);
                        }

                        .scalar-api-reference .cm-editor .cm-scroller {
                            height: auto !important;
                            min-height: 0 !important;
                            max-height: none !important;
                            overflow-y: auto !important;
                            overflow-x: auto !important;
                        }

                        .scalar-api-reference .cm-editor .cm-content {
                            max-height: none !important;
                            min-height: 100px !important;
                        }

                        .scalar-api-reference textarea {
                            overflow-y: auto !important;
                            overflow-x: auto !important;
                            scrollbar-width: auto !important;
                            -ms-overflow-style: auto !important;
                        }

                        .scalar-api-reference .cm-editor .cm-scroller::-webkit-scrollbar,
                        .scalar-api-reference textarea::-webkit-scrollbar {
                            display: block !important;
                            width: 8px !important;
                            height: 8px !important;
                        }
                    `,

                    // Urutkan daftar API Tags dan endpoint di sidebar Scalar.
                    tagsSorter: 'alpha',
                    operationsSorter: 'alpha',

                    onBeforeRequest: ({
                        requestBuilder
                    }) => {

                        requestBuilder.options.disableSecurity = true;

                        requestBuilder.headers.set(
                            'Authorization',
                            'Bearer ' + trialToken
                        );

                        requestBuilder.headers.set(
                            'Accept',
                            'application/json'
                        );
                    }
                });

                const editorObserver = new MutationObserver(() => {
                    window.requestAnimationFrame(attachRequestBodyResizers);
                });

                editorObserver.observe(container, {
                    childList: true,
                    subtree: true
                });

                attachRequestBodyResizers();

            } catch (error) {

                console.error('Swagger Error:', error);

                container.innerHTML = `
                    <div class="error">
                        Gagal memuat dokumentasi API.
                        <p>Periksa akses /docs/api.json
                        dan Console browser.</p>
                    </div>
                `;
            }
        }

        loadApiDocumentation();
    </script>

</body>

</html>
