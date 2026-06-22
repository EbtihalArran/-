import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = {
    vus: 100,         // 100 مستخدم وهمي بوقت واحد
    duration: '30s',   // الفحص يستمر لـ 30 ثانية
};

export default function () {
    let res = http.get('http://localhost/Store/public/api/products');

    console.log(`STATUS: ${res.status}`);

    // هون نراقب كم طلب نجح (200) وكم طلب انحظر (429)
    check(res, {
        'status is 200 (Success)': (r) => r.status === 200,
        'status is 429 (Throttled)': (r) => r.status === 429,
    });

    sleep(1); 
}