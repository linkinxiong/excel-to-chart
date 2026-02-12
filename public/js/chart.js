/**
 * 图表渲染模块
 */

(function(window) {
    'use strict';

    // 当前图表实例
    let chartInstance = null;
    let currentChartType = 'line-area';
    let chartData = null;

    /**
     * 初始化图表
     */
    function initChart() {
        const container = document.getElementById('echartContainer');
        if (!container) return;

        chartInstance = echarts.init(container);

        // 窗口大小改变时重新渲染
        window.addEventListener('resize', function() {
            if (chartInstance) {
                chartInstance.resize();
            }
        });

        // 加载默认模板并渲染空图表
        loadTemplateAndRender();
    }

    /**
     * 加载模板并渲染图表
     */
    async function loadTemplateAndRender() {
        try {
            const response = await fetch('/templates/' + currentChartType + '.json');
            const template = await response.json();

            // 使用模板渲染空图表
            renderEmptyChart(template);
        } catch (error) {
            console.error('加载模板失败:', error);
        }
    }

    /**
     * 渲染空图表（无数据状态）
     */
    function renderEmptyChart(template) {
        const option = template.option;
        option.color = template.colors;

        // 添加空数据提示
        option.title = {
            text: '请导入Excel数据',
            left: 'center',
            top: 'center',
            textStyle: {
                fontSize: 16,
                color: '#999'
            }
        };

        if (option.xAxis) {
            option.xAxis.data = [];
        }
        option.series = [];

        chartInstance.setOption(option, true);
    }

    /**
     * 渲染图表数据
     */
    function renderChart(data, chartType) {
        chartData = data;
        currentChartType = chartType || currentChartType;

        if (!chartInstance || !data) return;

        const months = data.months || [];
        const series = data.series || [];

        // 根据图表类型渲染
        switch (currentChartType) {
            case 'line-area':
                renderLineAreaChart(months, series);
                break;
            case 'bar-compare':
                renderBarChart(months, series);
                break;
            case 'pie-distribution':
                renderPieChart(series);
                break;
            default:
                renderLineAreaChart(months, series);
        }

        // 注意：右侧指标区不再随数据联动，保持固定内容供用户手动编辑

        // 更新总结区
        if (data.summary) {
            const summaryEl = document.querySelector('.summary-content');
            if (summaryEl) {
                summaryEl.innerHTML = data.summary;
            }
        }
    }

    /**
     * 渲染折线面积图
     */
    function renderLineAreaChart(months, series) {
        const option = {
            grid: {
                left: '5%',
                right: '5%',
                top: '10%',
                bottom: '15%',
                containLabel: true
            },
            tooltip: {
                trigger: 'axis',
                axisPointer: {
                    type: 'cross'
                }
            },
            legend: {
                data: series.map(s => s.name),
                top: '0%',
                textStyle: {
                    fontSize: 14
                }
            },
            xAxis: {
                type: 'category',
                data: months,
                boundaryGap: false,
                axisLabel: {
                    fontSize: 12
                }
            },
            yAxis: {
                type: 'value',
                axisLabel: {
                    fontSize: 12
                }
            },
            color: ['#2E75B6', '#F0A020', '#C8102E', '#28A745'],
            series: series.map((s, index) => ({
                name: s.name,
                type: 'line',
                data: s.data,
                smooth: true,
                symbol: 'circle',
                symbolSize: 6,
                lineStyle: {
                    width: 2
                },
                areaStyle: {
                    opacity: 0.3
                },
                emphasis: {
                    focus: 'series'
                }
            }))
        };

        chartInstance.setOption(option, true);
    }

    /**
     * 渲染柱状对比图
     */
    function renderBarChart(months, series) {
        const option = {
            grid: {
                left: '5%',
                right: '5%',
                top: '10%',
                bottom: '15%',
                containLabel: true
            },
            tooltip: {
                trigger: 'axis',
                axisPointer: {
                    type: 'shadow'
                }
            },
            legend: {
                data: series.map(s => s.name),
                top: '0%',
                textStyle: {
                    fontSize: 14
                }
            },
            xAxis: {
                type: 'category',
                data: months,
                axisLabel: {
                    fontSize: 12
                }
            },
            yAxis: {
                type: 'value',
                axisLabel: {
                    fontSize: 12
                }
            },
            color: ['#2E75B6', '#F0A020', '#C8102E', '#28A745'],
            series: series.map((s, index) => ({
                name: s.name,
                type: 'bar',
                data: s.data,
                barWidth: '30%',
                emphasis: {
                    focus: 'series'
                }
            }))
        };

        chartInstance.setOption(option, true);
    }

    /**
     * 渲染饼状分布图
     */
    function renderPieChart(series) {
        // 如果有多个系列，使用第一个系列的数据
        const data = series.length > 0 ? series[0].data : [];
        const seriesName = series.length > 0 ? series[0].name : '数据';
        const labels = chartData ? chartData.months : [];

        // 构建饼图数据
        const pieData = data.map((value, index) => ({
            name: labels[index] || ('项' + (index + 1)),
            value: value
        })).filter(d => d.value > 0); // 只显示有数据的项

        const option = {
            tooltip: {
                trigger: 'item',
                formatter: '{b}: {c} ({d}%)'
            },
            legend: {
                orient: 'vertical',
                left: 'left',
                top: 'center',
                data: pieData.map(d => d.name),
                textStyle: {
                    fontSize: 13
                }
            },
            color: ['#2E75B6', '#F0A020', '#C8102E', '#28A745', '#6C63FF', '#FFC107', '#00BCD4'],
            series: [{
                name: seriesName,
                type: 'pie',
                radius: ['40%', '70%'],
                center: ['60%', '50%'],
                data: pieData,
                emphasis: {
                    itemStyle: {
                        shadowBlur: 10,
                        shadowOffsetX: 0,
                        shadowColor: 'rgba(0, 0, 0, 0.5)'
                    }
                },
                label: {
                    formatter: '{b}\n{d}%'
                }
            }]
        };

        chartInstance.setOption(option, true);
    }

    /**
     * 更新右侧指标区
     */
    function updateMetricsArea(series) {
        const container = document.getElementById('metricsContainer');
        if (!container || series.length === 0) return;

        let html = '';

        series.forEach((s, index) => {
            const data = s.data || [];
            const sum = data.reduce((a, b) => a + b, 0);
            const avg = data.length > 0 ? (sum / data.length).toFixed(1) : 0;
            const max = data.length > 0 ? Math.max(...data) : 0;

            const colors = ['#2E75B6', '#F0A020', '#C8102E'];
            const color = colors[index % colors.length];

            html += `
                <div class="metric-card" style="background: linear-gradient(135deg, ${color} 0%, ${adjustColor(color, -30)} 100%);">
                    <div class="metric-year" contenteditable="true">${s.name}</div>
                    <div class="metric-label">总计: <span contenteditable="true">${sum}</span></div>
                    <div class="metric-label">平均: <span contenteditable="true">${avg}</span></div>
                    <div class="metric-label">峰值: <span contenteditable="true">${max}</span></div>
                </div>
            `;
        });

        // 如果有多个系列，添加对比信息
        if (series.length >= 2) {
            const sum1 = series[0].data.reduce((a, b) => a + b, 0);
            const sum2 = series[1].data.reduce((a, b) => a + b, 0);
            const change = ((sum2 - sum1) / (sum1 || 1) * 100).toFixed(1);
            const isUp = change >= 0;

            html += `
                <div class="metric-card metric-trend">
                    <div class="trend-icon" contenteditable="true">${isUp ? '⬆' : '⬇'} ${isUp ? '增长' : '下降'}${Math.abs(change)}%</div>
                </div>
            `;
        }

        container.innerHTML = html;
    }

    /**
     * 调整颜色亮度
     */
    function adjustColor(hex, amount) {
        const color = hex.replace('#', '');
        const num = parseInt(color, 16);
        let r = (num >> 16) + amount;
        let g = ((num >> 8) & 0x00FF) + amount;
        let b = (num & 0x0000FF) + amount;

        r = Math.max(0, Math.min(255, r));
        g = Math.max(0, Math.min(255, g));
        b = Math.max(0, Math.min(255, b));

        return '#' + ((r << 16) | (g << 8) | b).toString(16).padStart(6, '0');
    }

    /**
     * 切换图表类型
     */
    function switchChartType(type) {
        currentChartType = type;
        if (chartData) {
            renderChart(chartData, type);
        } else {
            loadTemplateAndRender();
        }
    }

    /**
     * 获取当前图表实例
     */
    function getChartInstance() {
        return chartInstance;
    }

    // 导出API
    window.ChartModule = {
        init: initChart,
        render: renderChart,
        switchType: switchChartType,
        getInstance: getChartInstance
    };

})(window);
