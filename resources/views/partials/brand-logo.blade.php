@props(['size' => 'h-9 w-9', 'withText' => false, 'textClass' => 'text-base font-bold tracking-tight text-base-content'])

<span class="inline-flex items-center gap-2.5">
    <svg
        class="{{ $size }} shrink-0"
        viewBox="0 0 40 40"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
        aria-hidden="true"
    >
        <rect width="40" height="40" rx="12" fill="#0f766e" />
        <path
            d="M11 16.5C11 15.1193 12.1193 14 13.5 14H26.5C27.8807 14 29 15.1193 29 16.5V22.5C29 27.1944 25.1944 31 20.5 31H19.5C14.8056 31 11 27.1944 11 22.5V16.5Z"
            fill="#ffffff"
        />
        <path
            d="M11 17.5C14.5 19.6 25.5 19.6 29 17.5"
            stroke="#99f6e4"
            stroke-width="1.8"
            stroke-linecap="round"
        />
        <circle cx="20" cy="11.25" r="2.75" fill="#99f6e4" />
        <path
            d="M16.5 25.25C17.3 23.3 18.6 22.5 20 22.5C21.4 22.5 22.7 23.3 23.5 25.25"
            stroke="#0f766e"
            stroke-width="2.2"
            stroke-linecap="round"
        />
        <circle cx="20" cy="20.75" r="1.4" fill="#0f766e" />
    </svg>

    @if ($withText)
        <span class="{{ $textClass }}">
            Saku<span class="text-primary">HR</span>
        </span>
    @endif
</span>
