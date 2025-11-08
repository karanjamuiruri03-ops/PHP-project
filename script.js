// script.js - JavaScript functionality for index.html
document.addEventListener('DOMContentLoaded', function() {
    // Favorite button functionality
    const favoriteBtns = document.querySelectorAll('.favorite-btn');
    favoriteBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            if (this.textContent === '♡') {
                this.textContent = '♥';
                this.style.background = '#e74c3c';
                this.style.color = 'white';
                alert('Added to favorites! Please login to save.');
            } else {
                this.textContent = '♡';
                this.style.background = 'white';
                this.style.color = '#e74c3c';
                alert('Removed from favorites!');
            }
        });
    });

    // Search functionality
    const searchBtn = document.querySelector('.search-btn');
    searchBtn.addEventListener('click', function() {
        const searchTerm = document.querySelector('.search-input').value;
        if (searchTerm.trim() !== '') {
            alert('Searching for: ' + searchTerm + '\nPlease login to access search features.');
            window.location.href = 'login.php';
        } else {
            alert('Please enter a search term');
        }
    });

    // Apply to adopt buttons
    const applyBtns = document.querySelectorAll('.apply-btn:not(.pending)');
    applyBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            alert('Please login or register to apply for adoption');
            window.location.href = 'login.php';
        });
    });

    // Filter functionality
    const filterSelects = document.querySelectorAll('.filter-select');
    filterSelects.forEach(select => {
        select.addEventListener('change', filterPets);
    });

    function filterPets() {
        const typeFilter = document.getElementById('pet-type').value;
        const ageFilter = document.getElementById('pet-age').value;
        const sizeFilter = document.getElementById('pet-size').value;
        const genderFilter = document.getElementById('pet-gender').value;

        const petCards = document.querySelectorAll('.pet-card');
        
        petCards.forEach(card => {
            const matchesType = !typeFilter || card.dataset.type === typeFilter;
            const matchesAge = !ageFilter || card.dataset.age === ageFilter;
            const matchesSize = !sizeFilter || card.dataset.size === sizeFilter;
            const matchesGender = !genderFilter || card.dataset.gender === genderFilter;

            if (matchesType && matchesAge && matchesSize && matchesGender) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    }

    // Smooth scrolling for navigation links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
});