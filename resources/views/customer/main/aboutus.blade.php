@extends('customer.layout.master')

@section('title',  'About Us' )

@section('body')

    <section class="about-section section-padding">
        <div class="my-container2">
            <div class="row">
                <div class="col-lg-6">
                    <div class="about-thumb d-flex">
                        <div class="about-thumb-items">
                            <img src="/customer/assets/img/about-thumb-list1.png" alt="about-thumb">
                        </div>
                        <div class="about-thumb-items">
                            <img src="/customer/assets/img/about-thumb-list2.png" alt="about-thumb">
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="about-content">
                        <span class="about-content-title mb-20"> Why Choose us</span>
                        <h2 class="mb-25">We do not buy from the open market & traders.</h2>
                        <p class="mb-20">Over 12 years of experience, Perfetto is well knownFrom Melbourne, with over 11 years old, Perfetto is known for coffee and innovation.</p>
                        <p class="mb-25">Starting with premium coffee roasted in Australia and Vietnam, Perfetto gradually asserted its leading position in the market by cooperating and becoming the exclusive distributor
                             of high-end brands such as De'Longhi , LaCimbali, Nutribullet and Kenwood.</p>
                    </div>
                    <div class="about-author d-flex align-items-center">
                        <div class="about-author-left">
                            <h4>Michael Huynh</h4>
                            <span>CEO - Founder</span>
                        </div>
                        <img src="/customer/assets/img/sign.png" alt="signature">
                    </div>
                </div>
            </div>
        </div>
    </section>
    <div class="counterup-banner-section counterup-banner-bg">
        <div class="my-container2">
            <div class="row row-cols-1">
                <div class="col">
                    <div class="counterup-banner-inner d-flex align-items-center justify-content-between">
                        <div class="counterup-banner-items text-center">
                            <h2 class="text-white">YEARS OF
                                <br>
                                FOUNDATION
                            </h2>
                            <span class="text-white js-counter" data-count="25">0</span>
                        </div>
                        <div class="counterup-banner-items text-center">
                            <h2 class="text-white">SKILLED TEAM
                                <br>
                                MEMBERS
                            </h2>
                            <span class="text-white js-counter" data-count="70">0</span>
                        </div>
                        <div class="counterup-banner-items text-center">
                            <h2 class="text-white">HAPPY
                                <br>
                                CUSTOMERS
                            </h2>
                            <span class="text-white js-counter" data-count="2500">0</span>
                        </div>
                        <div class="counterup-banner-items text-center">
                            <h2 class="text-white">MONTHLY
                                <br>
                                ORDERS
                            </h2>
                            <span class="text-white js-counter" data-count="1000">0</span>
                        </div>  
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection