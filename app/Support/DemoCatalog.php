<?php

namespace App\Support;

final class DemoCatalog
{
    // Name, retail price, category, opening delivery, cost per unit (INR).
    public const PRODUCTS = [
        ['Apples', 80, 'Produce', 20, 54],
        ['Bananas', 40, 'Produce', 15, 26],
        ['Whole milk', 55, 'Dairy', 12, 45],
        ['Brown bread', 45, 'Bakery', 7, 30],
        ['Basmati rice', 110, 'Pantry', 16, 84],
        ['Tea', 95, 'Drinks', 10, 65],
        ['Tomatoes', 35, 'Produce', 21, 23],
        ['Carrots', 60, 'Produce', 14, 41],
        ['Curd', 35, 'Dairy', 19, 24],
        ['Paneer', 125, 'Dairy', 10, 98],
        ['Butter', 65, 'Dairy', 8, 51],
        ['Croissant', 70, 'Bakery', 12, 42],
        ['Milk buns', 30, 'Bakery', 18, 20],
        ['Banana cake', 90, 'Bakery', 9, 59],
        ['Red lentils', 120, 'Pantry', 21, 89],
        ['Sunflower oil', 155, 'Pantry', 17, 121],
        ['Wheat flour', 65, 'Pantry', 20, 47],
        ['Orange juice', 85, 'Drinks', 18, 58],
        ['Filter coffee', 145, 'Drinks', 12, 108],
        ['Sparkling water', 40, 'Drinks', 30, 25],
        ['Salted peanuts', 50, 'Snacks', 20, 32],
        ['Potato chips', 25, 'Snacks', 32, 16],
        ['Oat cookies', 75, 'Snacks', 14, 52],
        ['Trail mix', 130, 'Snacks', 10, 92],
    ];

    public const CUSTOMERS = [
        'Walk-in', 'Maya', 'Arun', 'Leela', 'Dev', 'Nisha', 'Ravi',
        'Anjali', 'Ishan', 'Sara', 'Neha', 'Kabir', 'Asha',
    ];

    // Each row is one closed shift. Each sale uses a customer, product and quantity.
    public const SHIFTS = [
        [[1, 0, 2], [2, 5, 1], [3, 12, 3], [4, 15, 1]],
        [[5, 2, 4], [6, 7, 2], [7, 18, 1], [8, 21, 4]],
        [[9, 4, 2], [10, 3, 2], [11, 9, 1], [12, 20, 3]],
        [[0, 1, 3], [2, 13, 1], [5, 16, 2], [6, 10, 2]],
        [[7, 8, 2], [8, 11, 3], [9, 22, 2], [10, 17, 1]],
        [[11, 14, 1], [12, 23, 2], [0, 19, 3], [3, 6, 4]],
    ];
}
