<?php
if (!function_exists('renderPanoramaEditorTabButton')) {
    function renderPanoramaEditorTabButton(string $key, string $iconClass, string $label, bool $active = false): string
    {
        $class = '-mr-px w-full h-[4.5rem] rounded-r-md rounded-l-none border border-l-0 border-gray-200/60 bg-gray-200 text-xs font-medium text-gray-800 transition flex flex-col items-center justify-center gap-1';
        if (!$active) {
            $class .= ' hover:text-gray-800 hover:bg-white';
        }

        return sprintf(
            '<button type="button" role="tab" data-editor-tab="%s" class="%s"><i class="%s text-[13px]"></i><span>%s</span></button>',
            htmlspecialchars($key, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($class, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($iconClass, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($label, ENT_QUOTES, 'UTF-8')
        );
    }
}

if (!function_exists('renderPanoramaEditorPlaceholderPanel')) {
    function renderPanoramaEditorPlaceholderPanel(string $key, string $title, string $description, bool $hidden = true): string
    {
        $panelClass = 'space-y-3';
        if ($hidden) {
            $panelClass .= ' hidden';
        }

        return sprintf(
            '<div data-editor-panel="%s" class="%s"><div class="rounded-lg border border-gray-200 p-3"><div class="text-sm font-semibold text-gray-800 mb-1">%s</div><div class="text-xs text-gray-500">%s</div></div></div>',
            htmlspecialchars($key, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($panelClass, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($title, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($description, ENT_QUOTES, 'UTF-8')
        );
    }
}
