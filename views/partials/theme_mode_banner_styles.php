            /* 首页 / 社区 / 搜索 Banner 通用上下内阴影，暗色模式切换为上下内发光 */
            body[data-page-route="home"] main > .w-full > .relative.text-white.overflow-hidden:first-child,
            body[data-page-route="community"] main > .w-full.bg-white > .relative.text-white.overflow-hidden:first-child,
            body[data-page-route="search"] main > .w-full.bg-white > .relative.text-white.overflow-hidden:first-child {
                position: relative;
                isolation: isolate;
            }
            body[data-page-route="home"] main > .w-full > .relative.text-white.overflow-hidden:first-child > .absolute.inset-0,
            body[data-page-route="community"] main > .w-full.bg-white > .relative.text-white.overflow-hidden:first-child > .absolute.inset-0,
            body[data-page-route="search"] main > .w-full.bg-white > .relative.text-white.overflow-hidden:first-child > .absolute.inset-0 {
                z-index: 0;
            }
            body[data-page-route="home"] main > .w-full > .relative.text-white.overflow-hidden:first-child > .relative,
            body[data-page-route="community"] main > .w-full.bg-white > .relative.text-white.overflow-hidden:first-child > .relative,
            body[data-page-route="search"] main > .w-full.bg-white > .relative.text-white.overflow-hidden:first-child > .relative {
                position: relative;
                z-index: 2;
            }
            body[data-page-route="home"] main > .w-full > .relative.text-white.overflow-hidden:first-child::before,
            body[data-page-route="home"] main > .w-full > .relative.text-white.overflow-hidden:first-child::after,
            body[data-page-route="community"] main > .w-full.bg-white > .relative.text-white.overflow-hidden:first-child::before,
            body[data-page-route="community"] main > .w-full.bg-white > .relative.text-white.overflow-hidden:first-child::after,
            body[data-page-route="search"] main > .w-full.bg-white > .relative.text-white.overflow-hidden:first-child::before,
            body[data-page-route="search"] main > .w-full.bg-white > .relative.text-white.overflow-hidden:first-child::after {
                content: '';
                position: absolute;
                left: 0;
                right: 0;
                height: 34%;
                pointer-events: none;
                z-index: 1;
                transition: background 220ms ease, opacity 220ms ease;
            }
            body[data-page-route="home"] main > .w-full > .relative.text-white.overflow-hidden:first-child::before,
            body[data-page-route="community"] main > .w-full.bg-white > .relative.text-white.overflow-hidden:first-child::before,
            body[data-page-route="search"] main > .w-full.bg-white > .relative.text-white.overflow-hidden:first-child::before {
                top: 0;
                background:
                    linear-gradient(180deg, rgba(2, 6, 23, 0.34) 0%, rgba(15, 23, 42, 0.18) 32%, rgba(15, 23, 42, 0.04) 58%, rgba(15, 23, 42, 0) 100%),
                    radial-gradient(120% 90% at 50% 0%, rgba(15, 23, 42, 0.16) 0%, rgba(15, 23, 42, 0) 72%);
            }
            body[data-page-route="home"] main > .w-full > .relative.text-white.overflow-hidden:first-child::after,
            body[data-page-route="community"] main > .w-full.bg-white > .relative.text-white.overflow-hidden:first-child::after,
            body[data-page-route="search"] main > .w-full.bg-white > .relative.text-white.overflow-hidden:first-child::after {
                bottom: 0;
                background:
                    linear-gradient(0deg, rgba(2, 6, 23, 0.34) 0%, rgba(15, 23, 42, 0.18) 32%, rgba(15, 23, 42, 0.04) 58%, rgba(15, 23, 42, 0) 100%),
                    radial-gradient(120% 90% at 50% 100%, rgba(15, 23, 42, 0.16) 0%, rgba(15, 23, 42, 0) 72%);
            }
            .dark body[data-page-route="home"] main > .w-full > .relative.text-white.overflow-hidden:first-child::before,
            .dark body[data-page-route="community"] main > .w-full.bg-white > .relative.text-white.overflow-hidden:first-child::before,
            .dark body[data-page-route="search"] main > .w-full.bg-white > .relative.text-white.overflow-hidden:first-child::before {
                background: transparent;
            }
            .dark body[data-page-route="home"] main > .w-full > .relative.text-white.overflow-hidden:first-child::after,
            .dark body[data-page-route="community"] main > .w-full.bg-white > .relative.text-white.overflow-hidden:first-child::after,
            .dark body[data-page-route="search"] main > .w-full.bg-white > .relative.text-white.overflow-hidden:first-child::after {
                background: transparent;
            }
