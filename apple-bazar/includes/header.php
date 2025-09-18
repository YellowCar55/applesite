<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apple Bazar - Магазин техники Apple</title>
    <style>
        :root {
            --main-color: #0071e3;
            --dark-bg: #1d1d1f;
            --light-text: #f5f5f7;
            --gray-text: #86868b;
        }
.product-section {
    max-width: 1200px;
    margin: 30px auto;
    padding: 20px;
}
.product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 25px;
    margin-top: 20px;
}
.product-card {
    border: 1px solid #e0e0e0;
    padding: 20px;
    border-radius: 10px;
    transition: transform 0.3s;
}
.product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}
.price {
    font-weight: bold;
    font-size: 1.2rem;
    margin: 10px 0;
    color: #000;
}
.buy-btn {
    background: #0071e3;
    color: white;
    border: none;
    padding: 8px 20px;
    border-radius: 20px;
    cursor: pointer;
    transition: background 0.3s;
}
.buy-btn:hover {
    background: #0062c3;
}
        
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box;
            font-family: 'SF Pro Display', -apple-system, BlinkMacSystemFont, sans-serif;
        }
        
        body {
            background-color: #fafafa;
            color: #1d1d1f;
        }
        
        header {
            background: var(--dark-bg);
            color: white;
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        
        .header-container {
            max-width: 1300px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 20px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .logo-container {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .logo {
            height: 36px;
            transition: transform 0.3s;
        }
        
        .logo:hover {
            transform: scale(1.05);
        }
        
        .search-form {
            flex-grow: 1;
            max-width: 500px;
            margin: 0 25px;
            position: relative;
        }
        
        .search-form input {
            width: 100%;
            padding: 10px 20px;
            padding-left: 40px;
            border-radius: 20px;
            border: none;
            background: rgba(255,255,255,0.1);
            color: white;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .search-form input::placeholder {
            color: var(--gray-text);
        }
        
        .search-form input:focus {
            outline: none;
            background: rgba(255,255,255,0.2);
            box-shadow: 0 0 0 2px var(--main-color);
        }
        
        .search-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-text);
        }
        
        nav ul {
            display: flex;
            list-style: none;
            gap: 5px;
        }
        
        nav ul li a {
            color: var(--light-text);
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
            padding: 8px 15px;
            border-radius: 20px;
            transition: all 0.3s;
            white-space: nowrap;
        }
        
        nav ul li a:hover,
        nav ul li a.active {
            background: rgba(255,255,255,0.1);
            color: white;
        }
        
        /* Адаптивность */
        @media (max-width: 900px) {
            .header-container {
                flex-direction: column;
                padding: 15px;
            }
            
            .search-form {
                order: 3;
                width: 100%;
                margin: 10px 0;
            }
            
            nav ul {
                width: 100%;
                justify-content: center;
                flex-wrap: wrap;
            }
        }
        
        @media (max-width: 480px) {
            nav ul li a {
                padding: 6px 10px;
                font-size: 12px;
            }
            
            .logo {
                height: 30px;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="header-container">
            <a href="index.php" class="logo-container">
                <img src="images/logo.png" alt="Apple Bazar" class="logo">
            </a>
            
            <form class="search-form" action="search.php" method="get">
                <span class="search-icon">🔍</span>
                <input type="text" name="q" placeholder="Поиск iPhone, MacBook, iPad..." aria-label="Поиск по сайту">
            </form>
            
            <nav>
                <ul>
        	<li><a href="index.php">Главная</a></li>
        	<li><a href="iphone.php">iPhone</a></li>
        	<li><a href="ipad.php">iPad</a></li>
        	<li><a href="macbook.php">MacBook</a></li>
        	<li><a href="accessories.php">Аксессуары</a></li>
        	<li><a href="cart.php" class="cart-link">
    			Корзина 
    			<?php if (!empty($_SESSION['cart'])): ?>
        		<span class="cart-count"><?= array_sum($_SESSION['cart']) ?></span>
    			<?php endif; ?>
		</a></li>
        	<li><a href="account.php">Личный кабинет</a></li>
        	<li><a href="about.php">О нас</a></li>
        	<li><a href="contacts.php">Контакты</a></li>
    		</ul>
            </nav>
        </div>
    </header>
    <main>