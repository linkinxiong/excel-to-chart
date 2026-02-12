/**
 * 主入口文件
 */

(function() {
    'use strict';

    // 全局状态
    const state = {
        currentFile: null,
        originalFileName: null,  // 保存原始文件名
        chartData: null,
        chartType: 'line-area',
        titleManuallyEdited: false  // 标记标题是否被用户手动编辑过
    };

    // DOM元素
    const elements = {
        fileInput: null,
        chartTypeSelect: null,
        themeSelect: null,
        exportBtn: null,
        toggleMetrics: null,
        toggleSummary: null,
        loading: null,
        toast: null,
        metricsArea: null,
        summarySection: null,
        chartBody: null,
        chartContainer: null
    };

    /**
     * 初始化
     */
    function init() {
        // 获取DOM元素
        elements.fileInput = document.getElementById('fileInput');
        elements.chartTypeSelect = document.getElementById('chartType');
        elements.themeSelect = document.getElementById('themeSelect');
        elements.exportBtn = document.getElementById('exportBtn');
        elements.toggleMetrics = document.getElementById('toggleMetrics');
        elements.toggleSummary = document.getElementById('toggleSummary');
        elements.loading = document.getElementById('loading');
        elements.toast = document.getElementById('toast');
        elements.metricsArea = document.getElementById('metricsArea');
        elements.summarySection = document.getElementById('summarySection');
        elements.chartBody = document.getElementById('chartBody');
        elements.chartContainer = document.getElementById('chartContainer');

        // 初始化图表
        if (window.ChartModule) {
            window.ChartModule.init();
        }

        // 绑定事件
        bindEvents();
    }

    /**
     * 绑定事件
     */
    function bindEvents() {
        // 文件选择
        if (elements.fileInput) {
            elements.fileInput.addEventListener('change', handleFileSelect);
        }

        // 图表类型切换
        if (elements.chartTypeSelect) {
            elements.chartTypeSelect.addEventListener('change', handleChartTypeChange);
        }

        // 主题切换
        if (elements.themeSelect) {
            elements.themeSelect.addEventListener('change', handleThemeChange);
        }

        // 导出按钮
        if (elements.exportBtn) {
            elements.exportBtn.addEventListener('click', handleExport);
        }

        // 模块切换
        if (elements.toggleMetrics) {
            elements.toggleMetrics.addEventListener('change', handleToggleMetrics);
        }

        if (elements.toggleSummary) {
            elements.toggleSummary.addEventListener('change', handleToggleSummary);
        }

        // 拖拽上传
        document.body.addEventListener('dragover', handleDragOver);
        document.body.addEventListener('drop', handleDrop);
    }

    /**
     * 处理指标区切换
     */
    function handleToggleMetrics(e) {
        const isVisible = e.target.checked;

        if (elements.metricsArea) {
            if (isVisible) {
                elements.metricsArea.classList.remove('hidden');
            } else {
                elements.metricsArea.classList.add('hidden');
            }
        }

        if (elements.chartBody) {
            if (isVisible) {
                elements.chartBody.classList.remove('no-metrics');
            } else {
                elements.chartBody.classList.add('no-metrics');
            }
        }

        // 重新调整图表尺寸
        resizeChart();
    }

    /**
     * 处理总结区切换
     */
    function handleToggleSummary(e) {
        const isVisible = e.target.checked;

        if (elements.summarySection) {
            if (isVisible) {
                elements.summarySection.classList.remove('hidden');
            } else {
                elements.summarySection.classList.add('hidden');
            }
        }
    }

    /**
     * 重新调整图表尺寸
     */
    function resizeChart() {
        setTimeout(() => {
            if (window.ChartModule) {
                const chart = window.ChartModule.getInstance();
                if (chart) {
                    chart.resize();
                }
            }
        }, 100);
    }

    /**
     * 处理文件选择
     */
    async function handleFileSelect(e) {
        const file = e.target.files[0];
        if (!file) return;

        await processFile(file);
    }

    /**
     * 处理拖拽
     */
    function handleDragOver(e) {
        e.preventDefault();
        e.stopPropagation();
    }

    /**
     * 处理放置
     */
    async function handleDrop(e) {
        e.preventDefault();
        e.stopPropagation();

        const files = e.dataTransfer.files;
        if (files.length > 0) {
            const file = files[0];
            if (file.name.match(/\.(xlsx|xls)$/i)) {
                await processFile(file);
            } else {
                showToast('只支持Excel文件格式 (.xlsx, .xls)', 'error');
            }
        }
    }

    /**
     * 处理文件
     */
    async function processFile(file) {
        showLoading(true);

        try {
            // 保存原始文件名
            state.originalFileName = file.name;

            // 1. 上传文件
            const uploadResult = await uploadFile(file);
            if (!uploadResult.success) {
                throw new Error(uploadResult.error || '上传失败');
            }

            state.currentFile = uploadResult.filename;

            // 2. 解析Excel（传入原始文件名）
            const parseResult = await parseExcel(uploadResult.filename, file.name);
            if (!parseResult.success) {
                throw new Error(parseResult.error || '解析失败');
            }

            state.chartData = parseResult.data;

            // 3. 更新标题（使用原始文件名，去掉扩展名）
            const titleEl = document.querySelector('.main-title');
            if (titleEl && file.name) {
                const title = file.name.replace(/\.(xlsx|xls)$/i, '');
                titleEl.textContent = title;
            }

            // 4. 渲染图表
            if (window.ChartModule) {
                window.ChartModule.render(state.chartData, state.chartType);
            }

            showToast('数据导入成功！', 'success');

        } catch (error) {
            console.error('处理文件失败:', error);
            showToast(error.message || '处理文件失败', 'error');
        } finally {
            showLoading(false);
        }
    }

    /**
     * 上传文件
     */
    async function uploadFile(file) {
        const formData = new FormData();
        formData.append('file', file);

        const response = await fetch('/backend/upload.php', {
            method: 'POST',
            body: formData
        });

        return await response.json();
    }

    /**
     * 解析Excel
     */
    async function parseExcel(filename, originalName) {
        const response = await fetch('/backend/parse.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                filename: filename,
                originalName: originalName
            })
        });

        return await response.json();
    }

    /**
     * 处理图表类型切换
     */
    function handleChartTypeChange(e) {
        const type = e.target.value;
        state.chartType = type;

        if (window.ChartModule) {
            window.ChartModule.switchType(type);
        }
    }

    /**
     * 处理主题切换
     */
    function handleThemeChange(e) {
        const theme = e.target.value;
        const container = elements.chartContainer;

        if (!container) return;

        // 移除所有主题class
        container.classList.remove('theme-default', 'theme-minimal', 'theme-business', 'theme-flat', 'theme-luxury');

        // 添加新主题class
        container.classList.add('theme-' + theme);

        // 重新调整图表尺寸
        resizeChart();
    }

    /**
     * 处理导出
     */
    async function handleExport() {
        const captureArea = document.getElementById('captureArea');
        if (!captureArea) return;

        showLoading(true);
        showToast('正在生成图片...', 'success');

        // 添加导出模式（隐藏编辑提示等）
        document.body.classList.add('exporting');

        try {
            // 移除所有编辑状态的样式
            const editableElements = captureArea.querySelectorAll('[contenteditable="true"]');
            editableElements.forEach(el => {
                el.setAttribute('data-was-editable', 'true');
                el.removeAttribute('contenteditable');
            });

            // 临时修改样式以获得更好的导出效果
            const originalTransform = document.body.style.transform;
            const originalTransformOrigin = document.body.style.transformOrigin;
            document.body.style.transform = 'scale(1)';
            document.body.style.transformOrigin = 'top left';

            // 等待DOM更新
            await new Promise(resolve => setTimeout(resolve, 100));

            // 使用html2canvas导出
            const canvas = await html2canvas(captureArea, {
                scale: 2,
                backgroundColor: '#ffffff',
                logging: false,
                useCORS: true,
                allowTaint: true
            });

            // 恢复原始样式
            document.body.style.transform = originalTransform;
            document.body.style.transformOrigin = originalTransformOrigin;

            // 恢复contenteditable
            editableElements.forEach(el => {
                if (el.hasAttribute('data-was-editable')) {
                    el.setAttribute('contenteditable', 'true');
                    el.removeAttribute('data-was-editable');
                }
            });

            // 移除导出模式
            document.body.classList.remove('exporting');

            // 生成文件名
            const title = document.querySelector('.main-title')?.textContent || 'MCN数据报告';
            const filename = title.replace(/[<>:"/\\|?*]/g, '_') + '.png';

            // 下载图片
            canvas.toBlob(function(blob) {
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = filename;
                a.click();
                URL.revokeObjectURL(url);

                showLoading(false);
                showToast('导出成功！', 'success');
            }, 'image/png');

        } catch (error) {
            console.error('导出失败:', error);
            document.body.classList.remove('exporting');
            showLoading(false);
            showToast('导出失败，请重试', 'error');
        }
    }

    /**
     * 显示/隐藏加载动画
     */
    function showLoading(show) {
        if (elements.loading) {
            if (show) {
                elements.loading.classList.remove('hidden');
            } else {
                elements.loading.classList.add('hidden');
            }
        }
    }

    /**
     * 显示提示消息
     */
    function showToast(message, type = 'success') {
        if (!elements.toast) return;

        elements.toast.textContent = message;
        elements.toast.className = 'toast ' + type;

        setTimeout(() => {
            elements.toast.classList.add('hidden');
        }, 3000);
    }

    // 页面加载完成后初始化
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
