<?php
$themeToggleVariant = isset($themeToggleVariant) && $themeToggleVariant === 'mobile' ? 'mobile' : 'desktop';
$themeToggleSizeClass = $themeToggleVariant === 'mobile' ? 'h-9 w-9 sm:h-10 sm:w-10' : 'h-10 w-10';
$themeToggleIconClass = $themeToggleVariant === 'mobile' ? 'text-[15px]' : 'text-[17px]';
$themeToggleHoverClass = $themeToggleVariant === 'mobile'
    ? 'hover:shadow-[0_4px_15px_-3px_rgba(59,130,246,0.15)]'
    : 'hover:-translate-y-0.5 hover:shadow-[0_6px_20px_-4px_rgba(59,130,246,0.15)]';
?>
<button
    type="button"
    class="cursor-pointer relative overflow-hidden inline-flex <?php echo $themeToggleSizeClass; ?> items-center justify-center rounded-full border border-gray-200/80 bg-gray-50/80 text-gray-500 backdrop-blur-sm transition-all duration-500 hover:border-primary/30 hover:bg-white hover:text-primary <?php echo $themeToggleHoverClass; ?> group"
    data-theme-mode-toggle
    data-theme-mode="auto"
    aria-label="切换显示模式，当前：自动"
    title="显示模式：自动"
>
    <div class="absolute inset-0 bg-gradient-to-tr from-primary/0 to-primary/0 group-hover:from-primary/5 group-hover:to-transparent transition-colors duration-500"></div>
    <span class="absolute inset-0 flex items-center justify-center transition-all duration-500 opacity-100 scale-100 rotate-0" data-theme-mode-icon="auto">
        <i class="fa-solid fa-circle-half-stroke <?php echo $themeToggleIconClass; ?>"></i>
    </span>
    <span class="absolute inset-0 flex items-center justify-center transition-all duration-500 opacity-0 scale-50 -rotate-90 pointer-events-none" data-theme-mode-icon="light">
        <i class="fa-solid fa-sun <?php echo $themeToggleIconClass; ?>"></i>
    </span>
    <span class="absolute inset-0 flex items-center justify-center transition-all duration-500 opacity-0 scale-50 -rotate-90 pointer-events-none" data-theme-mode-icon="dark">
        <i class="fa-solid fa-moon <?php echo $themeToggleIconClass; ?>"></i>
    </span>
</button>
