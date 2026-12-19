@if ($page === 1)
    <table class="letterhead">
        <tr>
            <td class="logo-cell" @if ($forDompdf ?? false) width="100" @endif>
                <img src="{{ $logoSrc ?? asset('images/offer-letter/logo.png') }}" alt="Global Premier Law College crest">
            </td>
            <td class="brand-cell" @if ($forDompdf ?? false) width="280" @endif>
                <div class="brand">
                    <p class="brand-name">GLOBAL <span>PREMIER</span> COLLEGE</p>
                    <p>A project of</p>
                    <p class="group">Premier Group of Colleges</p>
                    <p>In academic partnership with the University of Wolverhampton, UK</p>
                </div>
            </td>
            <td class="contact-cell" @if ($forDompdf ?? false) width="260" @endif>
                <div class="contact">
                    <strong>Admissions Office</strong><br>
                    Knowledge Avenue, G Magnolia Park<br>
                    G.T. Road, Gujranwala, Pakistan<br>
                    T: {{ $letter['admissionsPhone'] }}<br>
                    E: <a href="mailto:{{ $letter['admissionsEmail'] }}">{{ $letter['admissionsEmail'] }}</a><br>
                    W: <a href="https://www.global.premiergroup.edu.pk">www.global.premiergroup.edu.pk</a>
                </div>
            </td>
        </tr>
    </table>
@else
    <header class="running-header">Global Premier College | Offer of Admission</header>
@endif
