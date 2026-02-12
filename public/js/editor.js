/**
 * 文字编辑模块
 * 增强contenteditable的编辑体验
 */

(function() {
    'use strict';

    /**
     * 初始化编辑器功能
     */
    function initEditor() {
        const captureArea = document.getElementById('captureArea');
        if (!captureArea) return;

        // 为所有contenteditable元素添加增强功能
        const editables = captureArea.querySelectorAll('[contenteditable="true"]');
        editables.forEach(enhanceEditable);

        // 监听动态添加的可编辑元素
        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                mutation.addedNodes.forEach(function(node) {
                    if (node.nodeType === 1) {
                        const newEditables = node.querySelectorAll('[contenteditable="true"]');
                        newEditables.forEach(enhanceEditable);

                        if (node.hasAttribute && node.hasAttribute('contenteditable')) {
                            enhanceEditable(node);
                        }
                    }
                });
            });
        });

        observer.observe(captureArea, {
            childList: true,
            subtree: true
        });
    }

    /**
     * 增强可编辑元素
     */
    function enhanceEditable(element) {
        // 避免重复处理
        if (element.hasAttribute('data-editor-enhanced')) {
            return;
        }
        element.setAttribute('data-editor-enhanced', 'true');

        // 聚焦时显示提示
        element.addEventListener('focus', function() {
            this.setAttribute('data-editing', 'true');
        });

        // 失焦时移除提示
        element.addEventListener('blur', function() {
            this.removeAttribute('data-editing');

            // 清理空内容
            const content = this.textContent.trim();
            if (content === '' && this.hasAttribute('data-placeholder')) {
                // 保留占位符效果
            }
        });

        // 处理粘贴事件，只保留纯文本
        element.addEventListener('paste', function(e) {
            e.preventDefault();

            const text = (e.clipboardData || window.clipboardData).getData('text');
            document.execCommand('insertText', false, text);
        });

        // 处理回车键
        element.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                // 在总结区域允许换行，其他区域阻止
                if (this.classList.contains('summary-content')) {
                    // 允许换行
                    return;
                }
                e.preventDefault();
                this.blur();
            }

            // Escape键退出编辑
            if (e.key === 'Escape') {
                e.preventDefault();
                this.blur();
            }
        });

        // 防止拖拽
        element.addEventListener('dragstart', function(e) {
            e.preventDefault();
        });
    }

    /**
     * 获取编辑器内容
     */
    function getEditorContent(selector) {
        const element = document.querySelector(selector);
        return element ? element.innerHTML : '';
    }

    /**
     * 设置编辑器内容
     */
    function setEditorContent(selector, content) {
        const element = document.querySelector(selector);
        if (element) {
            element.innerHTML = content;
        }
    }

    /**
     * 获取所有编辑器内容
     */
    function getAllEditorContent() {
        const captureArea = document.getElementById('captureArea');
        if (!captureArea) return {};

        const result = {};
        const editables = captureArea.querySelectorAll('[contenteditable="true"]');

        editables.forEach(function(el) {
            const className = Array.from(el.classList)
                .filter(c => c !== 'focused' && c !== 'editing')
                .join('.');

            if (className) {
                result[className] = el.innerHTML;
            } else {
                result[Object.keys(result).length] = el.innerHTML;
            }
        });

        return result;
    }

    // 页面加载完成后初始化
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initEditor);
    } else {
        initEditor();
    }

    // 导出API
    window.EditorModule = {
        getContent: getEditorContent,
        setContent: setEditorContent,
        getAllContent: getAllEditorContent
    };
})();
