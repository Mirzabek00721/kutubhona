// assets/js/script.js

// Hujjat yuklanganda ishga tushadi
document.addEventListener('DOMContentLoaded', function() {
    console.log('Kutubxona tizimi ishga tushdi');
    
    // Barcha xabarlarni 5 sekunddan keyin yo'qotish
    setTimeout(function() {
        var alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(function() {
                alert.remove();
            }, 500);
        });
    }, 5000);
    
    // Tab tizimi uchun
    initTabs();
    
    // Qidiruv uchun
    initSearch();
});

// Tab funksiyasi
function initTabs() {
    var tabs = document.querySelectorAll('.tab');
    var contents = document.querySelectorAll('.tab-content');
    
    tabs.forEach(function(tab) {
        tab.addEventListener('click', function() {
            // Barcha tablardan active klassini olib tashlash
            tabs.forEach(function(t) {
                t.classList.remove('active');
            });
            
            // Barcha kontentlardan active klassini olib tashlash
            contents.forEach(function(c) {
                c.classList.remove('active');
            });
            
            // Bosilgan tabga active klassini qo'shish
            this.classList.add('active');
            
            // Mos keladigan kontentni ko'rsatish
            var tabId = this.getAttribute('data-tab');
            document.getElementById(tabId).classList.add('active');
        });
    });
}

// Qidiruv funksiyasi
function initSearch() {
    var searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('keyup', function() {
            var searchText = this.value.toLowerCase();
            var table = document.querySelector('table');
            
            if (table) {
                var rows = table.querySelectorAll('tbody tr');
                
                rows.forEach(function(row) {
                    var text = row.textContent.toLowerCase();
                    if (text.indexOf(searchText) > -1) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            }
        });
    }
}

// Kitob qo'shish formati
function validateBookForm() {
    var title = document.getElementById('title').value.trim();
    var author = document.getElementById('author').value.trim();
    var quantity = document.getElementById('quantity').value;
    
    if (title === '' || author === '') {
        alert('Kitob nomi va muallifni kiriting!');
        return false;
    }
    
    if (quantity < 1) {
        alert('Kitob soni 1 dan kam bo\'lishi mumkin emas!');
        return false;
    }
    
    return true;
}

// Ijaraga berish formati
function validateLoanForm() {
    var bookId = document.getElementById('book_id').value;
    var memberId = document.getElementById('member_id').value;
    var loanDate = document.getElementById('loan_date').value;
    
    if (!bookId || !memberId || !loanDate) {
        alert('Barcha maydonlarni to\'ldiring!');
        return false;
    }
    
    return true;
}

// Sana formatlash
function formatDate(date) {
    var d = new Date(date);
    var year = d.getFullYear();
    var month = String(d.getMonth() + 1).padStart(2, '0');
    var day = String(d.getDate()).padStart(2, '0');
    
    return year + '-' + month + '-' + day;
}

// Hozirgi sanani olish
function getCurrentDate() {
    var today = new Date();
    return formatDate(today);
}

// Kitob qidirish (AJAX)
function searchBooks(query) {
    if (query.length < 2) return;
    
    fetch('search_books.php?q=' + encodeURIComponent(query))
        .then(response => response.json())
        .then(data => {
            // Natijalarni ko'rsatish
            displaySearchResults(data);
        })
        .catch(error => console.error('Xatolik:', error));
}

// A'zolarni qidirish (AJAX)
function searchMembers(query) {
    if (query.length < 2) return;
    
    fetch('search_members.php?q=' + encodeURIComponent(query))
        .then(response => response.json())
        .then(data => {
            // Natijalarni ko'rsatish
            displayMemberResults(data);
        })
        .catch(error => console.error('Xatolik:', error));
}

// Natijalarni ko'rsatish
function displaySearchResults(results) {
    var resultsDiv = document.getElementById('searchResults');
    if (!resultsDiv) return;
    
    resultsDiv.innerHTML = '';
    
    if (results.length === 0) {
        resultsDiv.innerHTML = '<p>Hech narsa topilmadi</p>';
        return;
    }
    
    var ul = document.createElement('ul');
    results.forEach(function(item) {
        var li = document.createElement('li');
        li.textContent = item.title + ' - ' + item.author;
        li.onclick = function() {
            selectBook(item);
        };
        ul.appendChild(li);
    });
    
    resultsDiv.appendChild(ul);
}

// Enter tugmasi bilan formani yuborish
document.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        var form = e.target.closest('form');
        if (form) {
            e.preventDefault();
            form.submit();
        }
    }
});