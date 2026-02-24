<template>
    <div class="auth" :style="{ backgroundImage: 'url(' + $panelLoginBackgroundImg + ')' }">
        <div class="login-wrapper">
            <div class="detail-card">
                <div class="auth-logo">
                    <a href="seller_uin"
                        style="display: flex; align-items: center; justify-content: flex-start;">
                        <img v-if="$appLogo != ''" :src="$storageUrl + $appLogo" style="height: 70px; width: 70px;"
                            alt='Logo' />
                        <img v-else :src="$baseUrl + '/images/logo.png'" style="height: 70px; width: 70px;"
                            alt='Logo' />
                        <h2 style="margin: 10px;">{{ $appName }}</h2>
                    </a>
                </div>
                <h4>Seller Complete Profile</h4>
                <p class="auth-subtitle text-primary">Please find below steps for obtaining enrolment number:</p>
                <p class="auth-subtitle text-primary">1. Access GST Portal (<a target="_blank" href="https://www.gst.gov.in/">https://www.gst.gov.in/</a>)</p>
                <p class="auth-subtitle text-primary">2. Select "Services" in top bar.</p>
                <p class="auth-subtitle text-primary">3. Select the "User Services" Tab and opt for "Generate User ID for Unregistered Applicant and proceed.</p>
                <p class="auth-subtitle text-primary">4. Fill the mandatory details like name of the seller, PAN details, e-mail id and mobile number, etc., Post verification of all the details submitted enrolment number will be generated on the GSTN portal.</p>
                <p class="auth-subtitle text-primary">Please refer the Guidance Note for Sellers for detailed procedure of applying for enrolment number.</p>
                
                <div class="auth-copyright">
                    <!--                    <a href="javascript:void(0)" class="text-primary font-weight-normal"> @ 2022 {{ $appName }}. All Right Reserved</a>-->
                    <a href="javascript:void(0)" class="text-primary font-weight-normal"> {{ $copyrightDetails }}</a>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
@import "../../../../node_modules/vue-multiselect/dist/vue-multiselect.min.css";

#auth {
    overflow: auto !important;
}

.auth {
    overflow-x: hidden !important;
}

.auth-logo {
    padding-bottom: 10px;
}
</style>