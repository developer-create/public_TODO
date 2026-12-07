                            <!-- Internship Policy Tab -->
                            <div class="tab-pane" id="internship_policy_tab">
                                <div class="policy-pages-container">
                                    @php
                                        $pages = \Modules\Essentials\Entities\PolicyTemplates::getTemplatePages('internship_policy');
                                        $totalPages = count($pages);
                                    @endphp
                                    
                                    @foreach($pages as $pageIndex => $pageContent)
                                        <div class="policy-page">
                                            <!-- Header on every page -->
                                            <div class="policy-page-header-section">
                                                <div class="policy-page-logo">
                                                    @php
                                                        $svgPath = public_path('images/logo-akalp.svg');
                                                        $svgBase64 = null;
                                                        if(file_exists($svgPath)) {
                                                            $svgContent = file_get_contents($svgPath);
                                                            $svgBase64 = 'data:image/svg+xml;base64,' . base64_encode($svgContent);
                                                        }
                                                    @endphp
                                                    @if($svgBase64)
                                                        <img src="{{ $svgBase64 }}" alt="AKALP Logo">
                                                    @else
                                                        <span class="policy-page-logo-text">AKALP</span>
                                                    @endif
                                                </div>
                                                <div class="policy-page-contact">
                                                    <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48Y2lyY2xlIGN4PSIxMiIgY3k9IjEyIiByPSIxMCIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjIiLz48cGF0aCBkPSJNMTIgNlYxMkwxNiAxNCIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjEuNSIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIi8+PC9zdmc+" alt="web"> www.akalptechnomediasolutions.com</p>
                                                    <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB4PSIyIiB5PSI0IiB3aWR0aD0iMjAiIGhlaWdodD0iMTYiIHJ4PSIyIiBzdHJva2U9IiM4QjE1MzgiIHN0cm9rZS13aWR0aD0iMiIvPjxwYXRoIGQ9Ik0yIDZMMTIgMTNMMjIgNiIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjIiIHN0cm9rZS1saW5lY2FwPSJyb3VuZCIgc3Ryb2tlLWxpbmVqb2luPSJyb3VuZCIvPjwvc3ZnPg==" alt="email"> akalptechnomediasolutions@gmail.com</p>
                                                    <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cGF0aCBkPSJNMyA5QzMgNS4xMzQwMSA2LjEzNDAxIDIgMTAgMkMxMy44NjYgMiAxNyA1LjEzNDAxIDE3IDlDMTcgMTQgMTAgMjIgMTAgMjJTMyAxNCAzIDlaIiBzdHJva2U9IiM4QjE1MzgiIHN0cm9rZS13aWR0aD0iMiIvPjxjaXJjbGUgY3g9IjEwIiBjeT0iOSIgcj0iMiIgZmlsbD0iIzhCMTUzOCIvPjwvc3ZnPg==" alt="phone"> +91 8085504485, +91 9826068413</p>
                                                </div>
                                            </div>
                                            
                                            <div class="policy-content-section">
                                                {!! $pageContent !!}
                                            </div>
                                            
                                            <!-- Acknowledgement on every page -->
                                            <div class="acknowledgement-box">
                                                <label>
                                                    <input type="checkbox" class="policy-acknowledgement" data-policy="internship_policy">
                                                    I acknowledge that I have read this section of the Internship Policy
                                                </label>
                                            </div>
                                            
                                            <div class="policy-page-number">Page {{ $pageIndex + 1 }} of {{ $totalPages }}</div>
                                            
                                            <!-- Footer -->
                                            <div class="policy-page-footer-section">
                                                <p><span class="policy-page-footer-icon">📍</span> Address: 3rd Floor B5-B6 Platinum Plaza, Near Mata Mandir, Bhopal</p>
                                                <p>This is an official document. Generated on {{ now()->format('d-m-Y H:i:s') }}</p>
                                            </div>
                                        </div>
                                    @endforeach
                                    
                                    <!-- Last Page - Signature -->
                                    <div class="policy-page">
                                        <!-- Header on final page -->
                                        <div class="policy-page-header-section">
                                            <div class="policy-page-logo">
                                                @php
                                                    $svgPath = public_path('images/logo-akalp.svg');
                                                    $svgBase64 = null;
                                                    if(file_exists($svgPath)) {
                                                        $svgContent = file_get_contents($svgPath);
                                                        $svgBase64 = 'data:image/svg+xml;base64,' . base64_encode($svgContent);
                                                    }
                                                @endphp
                                                @if($svgBase64)
                                                    <img src="{{ $svgBase64 }}" alt="AKALP Logo">
                                                @else
                                                    <span class="policy-page-logo-text">AKALP</span>
                                                @endif
                                            </div>
                                            <div class="policy-page-contact">
                                                <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48Y2lyY2xlIGN4PSIxMiIgY3k9IjEyIiByPSIxMCIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjIiLz48cGF0aCBkPSJNMTIgNlYxMkwxNiAxNCIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjEuNSIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIi8+PC9zdmc+" alt="web"> www.akalptechnomediasolutions.com</p>
                                                <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB4PSIyIiB5PSI0IiB3aWR0aD0iMjAiIGhlaWdodD0iMTYiIHJ4PSIyIiBzdHJva2U9IiM4QjE1MzgiIHN0cm9rZS13aWR0aD0iMiIvPjxwYXRoIGQ9Ik0yIDZMMTIgMTNMMjIgNiIgc3Ryb2tlPSIjOEIxNTM4IiBzdHJva2Utd2lkdGg9IjIiIHN0cm9rZS1saW5lY2FwPSJyb3VuZCIgc3Ryb2tlLWxpbmVqb2luPSJyb3VuZCIvPjwvc3ZnPg==" alt="email"> akalptechnomediasolutions@gmail.com</p>
                                                <p><img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAiIGhlaWdodD0iMTAiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cGF0aCBkPSJNMyA5QzMgNS4xMzQwMSA2LjEzNDAxIDIgMTAgMkMxMy44NjYgMiAxNyA1LjEzNDAxIDE3IDlDMTcgMTQgMTAgMjIgMTAgMjJTMyAxNCAzIDlaIiBzdHJva2U9IiM4QjE1MzgiIHN0cm9rZS13aWR0aD0iMiIvPjxjaXJjbGUgY3g9IjEwIiBjeT0iOSIgcj0iMiIgZmlsbD0iIzhCMTUzOCIvPjwvc3ZnPg==" alt="phone"> +91 8085504485, +91 9826068413</p>
                                            </div>
                                        </div>
                                        
                                        <div class="policy-page-header">
                                            <h2>Employee Acknowledgment & Signature</h2>
                                        </div>
                                        
                                        <div class="acknowledgement-box" style="margin-top: 40px;">
                                            <p style="margin: 0 0 15px 0; font-weight: 600; color: #8B1538;">
                                                By signing below, I confirm that:
                                            </p>
                                            <ul style="margin: 0; padding-left: 20px;">
                                                <li>I have read and understood the Internship Policy of Akalp Techno Media Solutions LLP</li>
                                                <li>I agree to abide by all terms and conditions stated in this policy</li>
                                                <li>I understand that violation of company policies may result in disciplinary action or termination</li>
                                            </ul>
                                        </div>
                                        
                                        <div class="signature-section-final">
                                            <h3>Signatures</h3>
                                            <div class="signature-boxes">
                                                <div class="signature-box">
                                                    <p>Employee Signature</p>
                                                    <div class="signature-upload-area" id="signature_upload_internship_policy">
                                                        <div style="text-align: center;">
                                                            <input type="file" class="signature-upload-input signature-file-input" data-policy="internship_policy" accept="image/*" style="display: none;">
                                                            <button type="button" class="upload-btn" onclick="$('.signature-file-input[data-policy=\'internship_policy\']').click();" style="display: block;">
                                                                Upload Signature
                                                            </button>
                                                            <img class="signature-preview-img" data-policy="internship_policy" src="" style="display: none; max-width: 150px; max-height: 80px; border: 1px solid #ddd; padding: 5px;">
                                                        </div>
                                                    </div>
                                                    <div class="signature-line"></div>
                                                    <div class="signature-name" id="employee_name_internship_policy">Employee Name</div>
                                                    <div class="signature-date" id="signature_date_internship_policy">Date: ___________</div>
                                                </div>
                                                
                                                <div class="signature-box">
                                                    <p>Company Representative</p>
                                                    @if(!empty($companySignDataUri))
                                                        <img src="{{ $companySignDataUri }}" alt="Authorized Signatory" class="company-signatory-image">
                                                    @else
                                                        <div style="height: 80px;"></div>
                                                    @endif
                                                    <div class="signature-line"></div>
                                                    <div class="signature-name">Authorized Signatory</div>
                                                    <div class="signature-date">Date: ___________</div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="policy-page-number">Page {{ $totalPages + 1 }} (Final)</div>
                                        
                                        <!-- Footer -->
                                        <div class="policy-page-footer-section">
                                            <p><span class="policy-page-footer-icon">📍</span> Address: 3rd Floor B5-B6 Platinum Plaza, Near Mata Mandir, Bhopal</p>
                                            <p>This is an official document. Generated on {{ now()->format('d-m-Y H:i:s') }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
