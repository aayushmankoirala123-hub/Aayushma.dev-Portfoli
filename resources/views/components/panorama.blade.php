{{-- Mountain panorama. The foreground meets the footer below. --}}
<svg class="panorama pointer-events-none absolute -right-px -bottom-px" viewBox="0 0 1600 480" aria-hidden="true">
    <defs>
        <path id="pine" d="M0 0 -5 15 -3 14 -8 23 -5 22 -11 33 -7 32 -14 45 -9 43 -16 55 -11 54 -19 66 -3 63 -2 72 2 72 3 63 18 66 11 54 16 55 9 43 14 45 6 31 11 33 5 22 8 23 3 14 5 15Z"/>
        <g id="pines">
            <use href="#pine" transform="translate(0 31) scale(.58)"/>
            <use href="#pine" transform="translate(14 13) scale(.85)"/>
            <use href="#pine" transform="translate(30 27) scale(.65)"/>
            <use href="#pine" transform="translate(45 0)"/>
            <use href="#pine" transform="translate(60 31) scale(.6)"/>
            <use href="#pine" transform="translate(71 17) scale(.8)"/>
            <use href="#pine" transform="translate(92 36) scale(.52)"/>
        </g>
        <path id="night-star" d="M0-10Q1-1 8 0Q1 1 0 10Q-1 1-8 0Q-1-1 0-10"/>
    </defs>

    {{-- The sun and moon share the same position above the pass. --}}
    <g class="dark:hidden">
        <circle cx="1076" cy="164" r="60" fill="#ffcb43"/>
        <path d="M768 186q47-10 93-7l41-7 74 6 45 4-49 1-15 4zM1011 198l70-8 31 4 43 3-70 3zM1363 117l109-11 39 5 69 3-104 4z" fill="#fff" opacity=".88"/>
        <path d="M913 113q13-1 20 8 6-11 19-13m-75 36q9 0 14 5 2-7 11-10m51 5q9-1 14 5 3-7 11-9"
            stroke="#344e81" stroke-width="3.2" fill="none" stroke-linecap="round"/>
    </g>
    <g class="hidden dark:block" fill="#ffdc85">
        <path d="M1098 102a56 56 0 1 0 27 95 54 54 0 0 1-27-95Z"/>
        <use href="#night-star" x="932" y="117"/><use href="#night-star" x="1467" y="102"/>
        <use href="#night-star" x="1162" y="72"/><use href="#night-star" x="788" y="215"/>
        <circle cx="1018" cy="70" r="2.5"/><circle cx="904" cy="178" r="3"/>
        <circle cx="1372" cy="94" r="2"/><circle cx="1557" cy="58" r="3"/>
        <circle cx="1158" cy="158" r="3"/><circle cx="1183" cy="120" r="2"/>
        <circle cx="992" cy="142" r="2"/><circle cx="849" cy="121" r="2"/>
    </g>

    {{-- Distant foothills, the snow line and the shaded faces of the peaks. --}}
    <path fill="var(--haze)" d="M0 480 126 463 184 465 295 444 401 453 554 414 595 421 721 363 735 365 807 318 836 319 876 280 912 261 960 210 975 221 1009 218 1055 262 1111 267 1292 216 1386 241 1459 177 1523 183 1578 133 1600 152V480Z"/>
    <path fill="var(--snow)" d="m876 280 36-19 48-51 15 11 34-3 46 44-47-27 7 19-27-19-26 26 13-28-22 8 7-21-20 24-5-2-21 22-7-1z"/>
    <path fill="var(--rock)" d="M571 448 795 370 854 327 902 313 930 286 965 278 984 252 1009 261 1046 236 1063 238 1112 184 1139 191 1180 150 1199 151 1236 111 1249 105 1284 61 1311 80 1323 99 1360 119 1372 138 1404 155 1437 199 1451 210 1497 188 1514 200 1556 163 1570 169 1600 148V480H571Z"/>
    <path fill="var(--shade)" d="m1284 61 27 19 12 19 37 20 12 19 32 17 33 44 14 11 38 35 86 107-427 51 102-91 22-64-3-42 23-48-17-24 22-33zM1112 184l27 7 27 33-116 107 40-84-19 4z"/>
    <path fill="var(--ice)" d="m1284 61 14 39-16 12-13 36-20 12-39 83 20-65-16 13-11 38-69 58 62-78 4-24-24 10-13 30-13-1-71 85 36-73-31 24-42 13-59 54 34-49-53 21 16-13 35-8 19-26 25 9 37-25 17 2 49-54 27 7 41-41 19 1 37-40 13-6Z"/>
    <path fill="var(--snow)" d="m1284 61-35 44-13 6-37 40-19-1-41 41-27-7-49 54-17-2-37 25 30-12 7 8 36-14 30-41-5 19 36-19-5 15 44-44 1 8 30-23-5 13 41-40-3 13 18-17 8-28 12-10 15 12-5 14 21 20 5-14 37 41-5-20 38 25 29 35-11-29-13-9-32-17-12-19-37-20-12-19Z"/>
    <path fill="var(--ice)" d="m1292 158 18-19 6 23 45 64-13-5-24-25 11 39-31-44 4 29-13-21-27 56 23-74ZM1420 248l77-60 17 12 42-37 14 6 30-21v81l-30-36-24 27 2-26-60 73 9-45-28 24 4-15Z"/>
    <path fill="var(--snow)" d="m1556 163 14 6 30-21-31 42-14-10-15 8ZM1151 265l37-27-20 36-47 23zM1203 253l33-49-17 50-61 59zM1258 158l-17 49 6-34zM1282 259l-27 62-46 20 50-60Z"/>
    <path fill="var(--ridge)" d="M0 480 199 467 308 458 466 441 522 446 673 402 747 410 840 382 952 318 997 308 1045 277 1067 278 1134 324 1186 341 1279 323 1346 284 1408 265 1431 235 1497 268 1600 191V480Z"/>
    <path fill="var(--hill)" d="M302 480 580 447 740 425 809 398 861 399 909 381 1011 394 1081 371 1141 367 1164 354 1262 383 1332 337 1417 323 1476 296 1518 286 1600 240V480Z"/>

    {{-- The pines use the footer color for one continuous silhouette. --}}
    <g fill="var(--footer)">
        <path d="M0 480 134 470 211 475 329 461 469 472 612 449 706 456 816 427 895 422 1035 446 1111 429 1204 421 1317 386 1414 376 1508 342 1600 323V480Z"/>
        <use href="#pines" transform="translate(690 431) scale(.35)"/>
        <use href="#pines" transform="translate(729 419) scale(.38)"/>
        <use href="#pines" transform="translate(773 403) scale(.45)"/>
        <use href="#pines" transform="translate(819 379) scale(.68)"/>
        <use href="#pines" transform="translate(880 389) scale(.56)"/>
        <use href="#pines" transform="translate(936 406) scale(.46)"/>
        <use href="#pines" transform="translate(1075 412) scale(.33)"/>
        <use href="#pines" transform="translate(1113 394) scale(.52)"/>
        <use href="#pines" transform="translate(1166 392) scale(.5)"/>
        <use href="#pines" transform="translate(1222 366) scale(.64)"/>
        <use href="#pines" transform="translate(1291 330) scale(.88)"/>
        <use href="#pines" transform="translate(1394 288) scale(1.25)"/>
        <use href="#pines" transform="translate(1518 209) scale(1.85)"/>
    </g>
</svg>
