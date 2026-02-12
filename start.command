#!/bin/bash
# MCN图表生成工具 - 一键启动脚本

# 切换到脚本所在目录
cd "$(dirname "$0")"

echo "🚀 正在启动 MCN 图表生成工具..."
echo ""

# 检查PHP
if ! command -v php &> /dev/null; then
    echo "❌ 未检测到PHP"
    echo "   macOS自带PHP，请确保系统正常"
    read -p "按回车退出..."
    exit 1
fi

PHP_VERSION=$(php -r 'echo PHP_VERSION;')
echo "✅ PHP版本: $PHP_VERSION"

# 清理旧的临时文件
echo ""
echo "🧹 清理临时文件..."
find "$(pwd)/public/uploads" -name "excel_*.xlsx" -type f +mtime +1 -delete 2>/dev/null || true

# 检查依赖，首次运行自动安装
if [ ! -d "vendor" ]; then
    echo ""
    echo "📦 正在安装依赖..."
    if ! command -v composer &> /dev/null; then
        echo "⚠️  未检测到Composer"
        echo "   请安装后重试: brew install composer"
        echo "   或访问: https://getcomposer.org/"
        read -p "按回车退出..."
        exit 1
    fi

    composer install --no-dev 2>/dev/null
    if [ $? -eq 0 ]; then
        echo "✅ 依赖安装完成"
    else
        echo "⚠️  依赖安装失败，请检查网络连接"
        read -p "按回车退出..."
        exit 1
    fi
fi

# 启动服务
PORT=8081
echo ""
echo "🌐 正在启动服务..."
php -S localhost:$PORT router.php > /dev/null 2>&1 &
SERVER_PID=$!

sleep 1

# 检查服务是否启动成功
if ! ps -p $SERVER_PID > /dev/null; then
    echo "❌ 服务启动失败"
    echo "   端口 $PORT 可能被占用"
    read -p "按回车退出..."
    exit 1
fi

# 打开浏览器
echo "✅ 服务已启动！"
echo "📍 地址: http://localhost:$PORT"
echo ""
open "http://localhost:$PORT" 2>/dev/null || {
    echo "💡 请手动打开浏览器访问: http://localhost:$PORT"
}

echo ""
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "  关闭此窗口将停止服务"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""

# 捕获退出信号，关闭服务
trap "echo ''; echo '🛑 正在停止服务...'; kill $SERVER_PID 2>/dev/null; echo '✅ 服务已停止'; exit 0" INT TERM

# 持续运行
while true; do
    sleep 1
    # 检查服务是否还在运行
    if ! ps -p $SERVER_PID > /dev/null; then
        echo "⚠️  服务已停止"
        break
    fi
done
