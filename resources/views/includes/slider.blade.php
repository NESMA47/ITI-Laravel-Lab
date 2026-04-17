<style>
    .carousel-item {
        height: 500px; 
        background-color: #000; 
    }

    .carousel-item img {
        height: 100%;
        width: auto;
        margin: 0 auto; 
        object-fit: contain; 
    }
</style>

<div id="carouselExampleCaptions" class="carousel slide" data-bs-ride="carousel">
    <div class="carousel-inner">
        <div class="carousel-item active">
            <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQAz2L-bYwFScFrQOyEJ4IyCBvMPSap1Je7fA&s" class="d-block" alt="Slider 1"> 
            <div class="carousel-caption d-none d-md-block">
                <h5>Welcome to ITIBlog</h5>
            </div>
        </div>
        <div class="carousel-item">
            <img src="https://www.publicdomainpictures.net/pictures/30000/nahled/daisy-on-the-wood.jpg" class="d-block" alt="Slider 2"> 
            <div class="carousel-caption d-none d-md-block">
                <p>Enjoy our beautiful blog content</p>
            </div>
        </div>
    </div>
    
    <button class="carousel-control-prev" type="button" data-bs-target="#carouselExampleCaptions" data-bs-slide="prev">
        <span class="carousel-control-prev-icon"></span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#carouselExampleCaptions" data-bs-slide="next">
        <span class="carousel-control-next-icon"></span>
    </button>
</div>