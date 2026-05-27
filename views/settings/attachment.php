<form action="<?php echo htmlspecialchars($settingsUrl('attachment'), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="space-y-6">
    <!-- 头像设置 -->
    <div class="space-y-3">
        <h3 class="text-sm font-semibold text-gray-900">头像设置</h3>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">头像最大尺寸（像素）</label>
            <input type="number" name="avatar_max_size_pixel" value="<?php echo htmlspecialchars($siteSettings['avatar_max_size_pixel'] ?? '200', ENT_QUOTES, 'UTF-8'); ?>" min="50" max="1000" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="200">
            <p class="mt-1 text-xs text-gray-500">上传的头像如果超过此尺寸将被等比例压缩。建议尺寸：200x200 像素</p>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">头像最大文件大小（MB）</label>
            <input type="number" name="avatar_max_size" value="<?php echo htmlspecialchars($siteSettings['avatar_max_size'] ?? '2', ENT_QUOTES, 'UTF-8'); ?>" min="1" max="10" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="2">
            <p class="mt-1 text-xs text-gray-500">允许上传的头像文件最大大小</p>
        </div>
    </div>

    <!-- 图像附件设置 -->
    <div class="space-y-3">
        <h3 class="text-sm font-semibold text-gray-900">图像附件设置</h3>
        <?php $imageForceCompress = ($siteSettings['image_force_compress'] ?? '1') === '1'; ?>
        <label class="flex items-center justify-between bg-gray-50 px-3 py-2 rounded-md hover:bg-gray-100 transition-colors cursor-pointer">
            <span class="text-sm font-medium text-gray-700">强制压缩图片</span>
            <div class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" id="image-force-compress" name="image_force_compress" class="peer sr-only" <?php echo $imageForceCompress ? 'checked' : ''; ?>>
                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
            </div>
        </label>
        <div id="image-compress-config" class="<?php echo $imageForceCompress ? '' : 'hidden'; ?> space-y-3">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">压缩后最大尺寸（像素）</label>
                <input type="number" name="image_max_size_pixel" value="<?php echo htmlspecialchars($siteSettings['image_max_size_pixel'] ?? '1920', ENT_QUOTES, 'UTF-8'); ?>" min="100" max="5000" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="1920">
                <p class="mt-1 text-xs text-gray-500">压缩后的图片最大尺寸（长边），短边等比例缩放。建议：1920 像素</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">缩略图尺寸（像素）</label>
                <input type="number" name="image_thumb_size" value="<?php echo htmlspecialchars($siteSettings['image_thumb_size'] ?? '300', ENT_QUOTES, 'UTF-8'); ?>" min="50" max="1000" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="300">
                <p class="mt-1 text-xs text-gray-500">生成的缩略图尺寸。建议：300x300 像素</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">压缩质量（1-100）</label>
                <input type="number" name="image_quality" value="<?php echo htmlspecialchars($siteSettings['image_quality'] ?? '85', ENT_QUOTES, 'UTF-8'); ?>" min="1" max="100" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="85">
                <p class="mt-1 text-xs text-gray-500">JPEG/PNG 压缩质量，数值越大质量越好但文件越大</p>
            </div>
        </div>
    </div>

    <!-- 视频附件设置 -->
    <div class="space-y-3">
        <h3 class="text-sm font-semibold text-gray-900">视频附件设置</h3>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">最大允许上传大小（MB）</label>
            <input type="number" name="video_max_size" value="<?php echo htmlspecialchars($siteSettings['video_max_size'] ?? '500', ENT_QUOTES, 'UTF-8'); ?>" min="1" max="2048" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="500">
            <p class="mt-1 text-xs text-gray-500">允许上传的视频文件最大大小（MB）</p>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">允许的视频格式</label>
            <div class="bg-gray-50 px-3 py-2 rounded-md">
                <?php
                $videoFormats = ['mp4', 'webm', 'ogg', 'mov', 'avi', 'mkv', 'flv', 'wmv'];
                $currentVideoFormats = explode(',', $siteSettings['video_allowed_formats'] ?? 'mp4,webm,ogg,mov,avi,mkv,flv,wmv');
                $currentVideoFormats = array_map('trim', $currentVideoFormats);
                $currentVideoFormats = array_filter($currentVideoFormats);
                // 获取所有自定义格式（包括已保存的和当前选中的）
                $savedCustomVideoFormats = explode(',', $siteSettings['video_custom_formats'] ?? '');
                $savedCustomVideoFormats = array_map('trim', $savedCustomVideoFormats);
                $savedCustomVideoFormats = array_filter($savedCustomVideoFormats);
                // 合并当前选中的自定义格式和已保存的自定义格式
                $customVideoFormats = array_unique(array_merge(
                    array_diff($currentVideoFormats, $videoFormats),
                    $savedCustomVideoFormats
                ));
                ?>
                <!-- 隐藏字段保存所有自定义格式 -->
                <input type="hidden" name="video_custom_formats" id="video-custom-formats-input" value="<?php echo htmlspecialchars(implode(',', $customVideoFormats), ENT_QUOTES, 'UTF-8'); ?>">
                <div class="flex flex-wrap gap-2" id="video-formats-container">
                    <?php foreach ($videoFormats as $format):
                        $checked = in_array($format, $currentVideoFormats) ? 'checked' : '';
                    ?>
                    <label class="inline-flex items-center space-x-1 bg-white px-2 py-1 rounded border border-gray-200 cursor-pointer hover:bg-gray-50 h-7">
                        <input type="checkbox" name="video_formats[]" value="<?php echo $format; ?>" <?php echo $checked; ?> class="rounded text-primary focus:ring-primary">
                        <span class="text-xs text-gray-700 uppercase leading-none"><?php echo $format; ?></span>
                    </label>
                    <?php endforeach; ?>
                    <?php foreach ($customVideoFormats as $customFormat): if (trim($customFormat) !== ''): 
                        $checked = in_array($customFormat, $currentVideoFormats) ? 'checked' : '';
                    ?>
                    <label class="inline-flex items-center space-x-1 bg-primary/10 px-2 py-1 rounded border border-primary/30 cursor-pointer hover:bg-primary/20 custom-format-tag h-7">
                        <input type="checkbox" name="video_formats[]" value="<?php echo htmlspecialchars($customFormat); ?>" <?php echo $checked; ?> class="rounded text-primary focus:ring-primary">
                        <span class="text-xs text-primary uppercase leading-none"><?php echo htmlspecialchars($customFormat); ?></span>
                        <button type="button" onclick="removeCustomFormat(this, 'video')" class="ml-1 text-primary hover:text-red-500 leading-none cursor-pointer" title="删除">
                            <i class="fa fa-circle-xmark text-xs"></i>
                        </button>
                    </label>
                    <?php endif; endforeach; ?>
                </div>
                <div class="mt-2 flex gap-2">
                    <input type="text" id="custom-video-format" placeholder="输入格式，如: 3gp" class="flex-1 px-3 py-1.5 border border-gray-300 rounded text-sm" maxlength="10">
                    <button type="button" onclick="addCustomFormat('video')" class="px-3 py-1.5 bg-primary text-white rounded text-sm hover:bg-primary/90 cursor-pointer">添加</button>
                </div>
            </div>
            <p class="mt-1 text-xs text-gray-500">勾选允许上传的视频格式，也可输入自定义格式</p>
        </div>
    </div>

    <!-- 音频附件设置 -->
    <div class="space-y-3">
        <h3 class="text-sm font-semibold text-gray-900">音频附件设置</h3>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">最大允许上传大小（MB）</label>
            <input type="number" name="audio_max_size" value="<?php echo htmlspecialchars($siteSettings['audio_max_size'] ?? '50', ENT_QUOTES, 'UTF-8'); ?>" min="1" max="500" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="50">
            <p class="mt-1 text-xs text-gray-500">允许上传的音频文件最大大小（MB）</p>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">允许的音频格式</label>
            <div class="bg-gray-50 px-3 py-2 rounded-md">
                <?php
                $audioFormats = ['mp3', 'wav', 'ogg', 'aac', 'flac', 'm4a', 'wma'];
                $currentAudioFormats = explode(',', $siteSettings['audio_allowed_formats'] ?? 'mp3,wav,ogg,aac,flac,m4a,wma');
                $currentAudioFormats = array_map('trim', $currentAudioFormats);
                $currentAudioFormats = array_filter($currentAudioFormats);
                // 获取所有自定义格式（包括已保存的和当前选中的）
                $savedCustomAudioFormats = explode(',', $siteSettings['audio_custom_formats'] ?? '');
                $savedCustomAudioFormats = array_map('trim', $savedCustomAudioFormats);
                $savedCustomAudioFormats = array_filter($savedCustomAudioFormats);
                // 合并当前选中的自定义格式和已保存的自定义格式
                $customAudioFormats = array_unique(array_merge(
                    array_diff($currentAudioFormats, $audioFormats),
                    $savedCustomAudioFormats
                ));
                ?>
                <!-- 隐藏字段保存所有自定义格式 -->
                <input type="hidden" name="audio_custom_formats" id="audio-custom-formats-input" value="<?php echo htmlspecialchars(implode(',', $customAudioFormats), ENT_QUOTES, 'UTF-8'); ?>">
                <div class="flex flex-wrap gap-2" id="audio-formats-container">
                    <?php foreach ($audioFormats as $format):
                        $checked = in_array($format, $currentAudioFormats) ? 'checked' : '';
                    ?>
                    <label class="inline-flex items-center space-x-1 bg-white px-2 py-1 rounded border border-gray-200 cursor-pointer hover:bg-gray-50 h-7">
                        <input type="checkbox" name="audio_formats[]" value="<?php echo $format; ?>" <?php echo $checked; ?> class="rounded text-primary focus:ring-primary">
                        <span class="text-xs text-gray-700 uppercase leading-none"><?php echo $format; ?></span>
                    </label>
                    <?php endforeach; ?>
                    <?php foreach ($customAudioFormats as $customFormat): if (trim($customFormat) !== ''): 
                        $checked = in_array($customFormat, $currentAudioFormats) ? 'checked' : '';
                    ?>
                    <label class="inline-flex items-center space-x-1 bg-primary/10 px-2 py-1 rounded border border-primary/30 cursor-pointer hover:bg-primary/20 custom-format-tag h-7">
                        <input type="checkbox" name="audio_formats[]" value="<?php echo htmlspecialchars($customFormat); ?>" <?php echo $checked; ?> class="rounded text-primary focus:ring-primary">
                        <span class="text-xs text-primary uppercase leading-none"><?php echo htmlspecialchars($customFormat); ?></span>
                        <button type="button" onclick="removeCustomFormat(this, 'audio')" class="ml-1 text-primary hover:text-red-500 leading-none cursor-pointer" title="删除">
                            <i class="fa fa-circle-xmark text-xs"></i>
                        </button>
                    </label>
                    <?php endif; endforeach; ?>
                </div>
                <div class="mt-2 flex gap-2">
                    <input type="text" id="custom-audio-format" placeholder="输入格式，如: opus" class="flex-1 px-3 py-1.5 border border-gray-300 rounded text-sm" maxlength="10">
                    <button type="button" onclick="addCustomFormat('audio')" class="px-3 py-1.5 bg-primary text-white rounded text-sm hover:bg-primary/90 cursor-pointer">添加</button>
                </div>
            </div>
            <p class="mt-1 text-xs text-gray-500">勾选允许上传的音频格式，也可输入自定义格式</p>
        </div>
    </div>

    <!-- 全景图片设置 -->
    <div class="space-y-3">
        <h3 class="text-sm font-semibold text-gray-900">全景图片设置</h3>
        <?php
        $panoGlobalQueueEnabled = ($siteSettings['pano_global_queue_enabled'] ?? '1') === '1';
        $panoGlobalQueueConcurrency = (int) ($siteSettings['pano_global_queue_concurrency'] ?? 1);
        $panoGlobalQueueConcurrency = max(1, min(8, $panoGlobalQueueConcurrency));
        ?>
        <label class="flex items-center justify-between bg-gray-50 px-3 py-2 rounded-md hover:bg-gray-100 transition-colors cursor-pointer">
            <span class="text-sm font-medium text-gray-700">启用全站全景切片并发限制</span>
            <div class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" id="pano-global-queue-enabled" name="pano_global_queue_enabled" class="peer sr-only" <?php echo $panoGlobalQueueEnabled ? 'checked' : ''; ?>>
                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
            </div>
        </label>
        <div id="pano-global-queue-config" class="<?php echo $panoGlobalQueueEnabled ? '' : 'hidden'; ?> space-y-3">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">全站并发处理数量（1-8）</label>
                <input type="number" name="pano_global_queue_concurrency" value="<?php echo htmlspecialchars((string) $panoGlobalQueueConcurrency, ENT_QUOTES, 'UTF-8'); ?>" min="1" max="8" class="w-full px-4 py-2 border border-gray-300 rounded-md text-sm" placeholder="1">
                <p class="mt-1 text-xs text-gray-500">表示同一时刻全站允许同时处理的全景切片任务数。设置越大吞吐越高，但更占 CPU / 内存 / 磁盘 IO。</p>
                <p class="mt-1 text-xs text-gray-500">建议参考：1 核 1G 选 1；2 核 4G 选 1-2；4 核 8G 选 2-3；8 核 16G 及以上可从 3-4 起逐步压测。</p>
                <p class="mt-1 text-xs text-gray-500">关闭此开关后，不再启用全站统一并发限制。</p>
            </div>
        </div>
    </div>

    <div class="flex items-center justify-end">
        <button type="submit" class="px-6 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors cursor-pointer">保存设置</button>
    </div>
</form>
<script>
(function(){
    var compressToggle = document.getElementById('image-force-compress');
    var compressConfig = document.getElementById('image-compress-config');
    var panoQueueToggle = document.getElementById('pano-global-queue-enabled');
    var panoQueueConfig = document.getElementById('pano-global-queue-config');

    if (compressToggle && compressConfig) {
        compressToggle.addEventListener('change', function(){
            compressConfig.classList.toggle('hidden', !compressToggle.checked);
        });
    }
    if (panoQueueToggle && panoQueueConfig) {
        panoQueueToggle.addEventListener('change', function(){
            panoQueueConfig.classList.toggle('hidden', !panoQueueToggle.checked);
        });
    }

    // 添加自定义格式
    window.addCustomFormat = function(type) {
        var input = document.getElementById('custom-' + type + '-format');
        var container = document.getElementById(type + '-formats-container');
        var hiddenInput = document.getElementById(type + '-custom-formats-input');
        var value = input.value.trim().toLowerCase().replace(/[^a-z0-9]/g, '');

        if (!value) {
            return;
        }

        // 检查是否已存在（包括预设格式和自定义格式）
        var existingInputs = container.querySelectorAll('input[name="' + type + '_formats[]"]');
        for (var i = 0; i < existingInputs.length; i++) {
            if (existingInputs[i].value === value) {
                window.showTwToast({ type: 'warning', title: '提示', message: '该格式已存在' });
                input.value = '';
                return;
            }
        }

        // 创建新的格式标签
        var label = document.createElement('label');
        label.className = 'inline-flex items-center space-x-1 bg-primary/10 px-2 py-1 rounded border border-primary/30 cursor-pointer hover:bg-primary/20 custom-format-tag h-7';
        label.innerHTML = '<input type="checkbox" name="' + type + '_formats[]" value="' + value + '" checked class="rounded text-primary focus:ring-primary">' +
                         '<span class="text-xs text-primary uppercase leading-none">' + value + '</span>' +
                         '<button type="button" onclick="removeCustomFormat(this, \'' + type + '\')" class="ml-1 text-primary hover:text-red-500 leading-none cursor-pointer" title="删除">' +
                         '<i class="fa fa-circle-xmark text-xs"></i></button>';

        container.appendChild(label);
        
        // 更新隐藏字段
        updateCustomFormatsHiddenInput(type);
        
        input.value = '';
    };

    // 删除自定义格式
    window.removeCustomFormat = function(btn, type) {
        var label = btn.closest('.custom-format-tag');
        if (label) {
            label.remove();
            // 更新隐藏字段
            updateCustomFormatsHiddenInput(type);
        }
    };
    
    // 更新隐藏字段的值
    function updateCustomFormatsHiddenInput(type) {
        var container = document.getElementById(type + '-formats-container');
        var hiddenInput = document.getElementById(type + '-custom-formats-input');
        var customLabels = container.querySelectorAll('.custom-format-tag');
        var formats = [];
        
        customLabels.forEach(function(label) {
            var input = label.querySelector('input[type="checkbox"]');
            if (input) {
                formats.push(input.value);
            }
        });
        
        if (hiddenInput) {
            hiddenInput.value = formats.join(',');
        }
    }

    // 回车键添加
    document.getElementById('custom-video-format').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            addCustomFormat('video');
        }
    });

    document.getElementById('custom-audio-format').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            addCustomFormat('audio');
        }
    });
})();
</script>
