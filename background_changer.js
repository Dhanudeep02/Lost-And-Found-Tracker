document.addEventListener('DOMContentLoaded', function() {
    const htmlElement = document.documentElement;
    const bodyElement = document.body;


    const images = [
        "/user_system/images/backgrounds/bg1.jpg", 
        "/user_system/images/backgrounds/bg2.jpg",
        "/user_system/images/backgrounds/bg3.jpg",
        "/user_system/images/backgrounds/bg4.jpg"
    ];
    let currentIndex = 0;
    const intervalTime = 3000;
    function changeBackground() {
        const imageUrl = images[currentIndex];
        htmlElement.style.backgroundImage = `url('${imageUrl}')`;
        bodyElement.style.backgroundImage = `url('${imageUrl}')`; 
        
        currentIndex = (currentIndex + 1) % images.length;
    }
    images.forEach(imgUrl => {
        const img = new Image();
        img.src = imgUrl;
    });
    changeBackground();
    setInterval(changeBackground, intervalTime);
});