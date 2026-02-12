#!/bin/bash
# PHP环境自动安装脚本

echo "=========================================="
echo "   MCN图表生成工具 - PHP环境安装"
echo "=========================================="
echo ""
echo "此脚本将自动安装 PHP 环境"
echo "安装过程可能需要 5-10 分钟，请耐心等待"
echo ""

# 切换到脚本所在目录
cd "$(dirname "$0")"

# 检查是否已安装PHP
if command -v php &> /dev/null; then
    PHP_VERSION=$(php -r 'echo PHP_VERSION;')
    echo "✅ PHP已安装: $PHP_VERSION"
    echo ""
    echo "无需重复安装，请直接双击 start.command 启动工具"
    read -p "按回车退出..."
    exit 0
fi

echo "⚠️  未检测到 PHP，开始安装..."
echo ""

# 检查Homebrew
if ! command -v brew &> /dev/null; then
    echo "📦 正在安装 Homebrew（包管理器）..."
    echo "安装过程中可能需要你输入密码确认"
    echo ""

    /bin/bash -c "$(curl -fsSL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)"

    if [ $? -ne 0 ]; then
        echo ""
        echo "❌ Homebrew 安装失败"
        echo "请检查网络连接，或手动安装 Homebrew:"
        echo "   访问 https://brew.sh 按照指引操作"
        read -p "按回车退出..."
        exit 1
    fi

    echo ""
    echo "✅ Homebrew 安装完成"

    # 安装后可能需要配置PATH
    if ! grep -q "eval \"\$(/opt/homebrew/bin/brew shellenv)\"" ~/.zprofile 2>/dev/null; then
        echo 'eval "$(/opt/homebrew/bin/brew shellenv)"' >> ~/.zprofile
        eval "$(/opt/homebrew/bin/brew shellenv)"
    fi
fi

echo ""
echo "📦 正在安装 PHP..."
brew install php

if [ $? -eq 0 ]; then
    echo ""
    echo "=========================================="
    echo "✅ PHP 安装完成！"
    echo "=========================================="
    echo ""
    PHP_VERSION=$(php -r 'echo PHP_VERSION;')
    echo "PHP版本: $PHP_VERSION"
    echo ""
    echo "🎉 现在可以双击 start.command 启动工具了！"
else
    echo ""
    echo "❌ PHP 安装失败"
    echo "请手动执行: brew install php"
fi

echo ""
read -p "按回车退出..."
