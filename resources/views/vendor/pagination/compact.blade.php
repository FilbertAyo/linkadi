@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex items-center justify-center">
        <ul class="inline-flex items-center gap-1 text-sm">
            {{-- Previous --}}
            @if ($paginator->onFirstPage())
                <li aria-disabled="true">
                    <span class="inline-flex items-center px-3 py-1.5 rounded-md text-gray-400 bg-gray-50 border border-gray-200 cursor-not-allowed select-none">
                        {!! __('pagination.previous') !!}
                    </span>
                </li>
            @else
                <li>
                    <a href="{{ $paginator->previousPageUrl() }}"
                       rel="prev"
                       class="inline-flex items-center px-3 py-1.5 rounded-md text-gray-700 bg-white border border-gray-200 hover:bg-gray-50">
                        {!! __('pagination.previous') !!}
                    </a>
                </li>
            @endif

            {{-- Page numbers with ellipsis --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li aria-disabled="true">
                        <span class="inline-flex items-center px-2 py-1.5 text-gray-500 select-none">{{ $element }}</span>
                    </li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li aria-current="page">
                                <span class="inline-flex items-center justify-center min-w-[2rem] px-3 py-1.5 rounded-md bg-brand-600 text-white font-medium">{{ $page }}</span>
                            </li>
                        @else
                            <li>
                                <a href="{{ $url }}"
                                   class="inline-flex items-center justify-center min-w-[2rem] px-3 py-1.5 rounded-md text-gray-700 bg-white border border-gray-200 hover:bg-gray-50">
                                    {{ $page }}
                                </a>
                            </li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next --}}
            @if ($paginator->hasMorePages())
                <li>
                    <a href="{{ $paginator->nextPageUrl() }}"
                       rel="next"
                       class="inline-flex items-center px-3 py-1.5 rounded-md text-gray-700 bg-white border border-gray-200 hover:bg-gray-50">
                        {!! __('pagination.next') !!}
                    </a>
                </li>
            @else
                <li aria-disabled="true">
                    <span class="inline-flex items-center px-3 py-1.5 rounded-md text-gray-400 bg-gray-50 border border-gray-200 cursor-not-allowed select-none">
                        {!! __('pagination.next') !!}
                    </span>
                </li>
            @endif
        </ul>
    </nav>
@endif
