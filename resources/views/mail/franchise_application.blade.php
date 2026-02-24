<!-- Header Section -->
<div style="background: linear-gradient(135deg, rgba(252, 46, 107, 0.93) 0%, rgba(220, 38, 94, 0.93) 100%); padding: 30px 20px; text-align: center; border-radius: 10px 10px 0 0;">
    <h1 style="color: white; margin: 0; font-size: 28px; font-weight: 600; text-shadow: 0 2px 4px rgba(0,0,0,0.3);">
        🏢 New Warehouse Franchise Application
    </h1>
    <p style="color: rgba(255,255,255,0.9); margin: 10px 0 0 0; font-size: 16px;">
        Application submitted on {{ \Carbon\Carbon::parse($application['submitted_at'])->format('F j, Y \a\t g:i A') }}
    </p>
</div>

<!-- Main Content -->
<div style="background: white; padding: 30px; border-radius: 0 0 10px 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">

    <!-- Applicant Details Section -->
    <div style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); padding: 25px; border-radius: 12px; margin-bottom: 25px; border-left: 5px solid rgba(252, 46, 107, 0.93);">
        <h2 style="color: rgba(252, 46, 107, 0.93); margin: 0 0 20px 0; font-size: 22px; font-weight: 600; display: flex; align-items: center;">
            👤 <span style="margin-left: 10px;">Applicant Details</span>
        </h2>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
            <div style="background: white; padding: 15px; border-radius: 8px; border: 1px solid #dee2e6;">
                <strong style="color: #495057; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px;">Full Name</strong>
                <div style="color: #212529; font-size: 16px; margin-top: 5px; font-weight: 500;">{{ $application['name'] }}</div>
            </div>
            <div style="background: white; padding: 15px; border-radius: 8px; border: 1px solid #dee2e6;">
                <strong style="color: #495057; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px;">Email Address</strong>
                <div style="color: #212529; font-size: 16px; margin-top: 5px; font-weight: 500;">{{ $application['email'] }}</div>
            </div>
            <div style="background: white; padding: 15px; border-radius: 8px; border: 1px solid #dee2e6;">
                <strong style="color: #495057; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px;">Mobile Number</strong>
                <div style="color: #212529; font-size: 16px; margin-top: 5px; font-weight: 500;">{{ $application['mobile_number'] }}</div>
            </div>
        </div>
    </div>

    <!-- Franchise Information Section -->
    <div style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); padding: 25px; border-radius: 12px; margin-bottom: 25px; border-left: 5px solid #17a2b8;">
        <h2 style="color: #17a2b8; margin: 0 0 20px 0; font-size: 22px; font-weight: 600; display: flex; align-items: center;">
            🏭 <span style="margin-left: 10px;">Franchise Information</span>
        </h2>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
            <div style="background: white; padding: 15px; border-radius: 8px; border: 1px solid #dee2e6;">
                <strong style="color: #495057; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px;">Franchise Type(s)</strong>
                <div style="color: #212529; font-size: 16px; margin-top: 5px;">
                    @foreach($application['franchise_types'] as $type)
                        <div style="background: #e3f2fd; padding: 8px 12px; border-radius: 6px; margin: 5px 0; border-left: 3px solid #2196f3;">
                            ✓ {{ $type }}
                        </div>
                    @endforeach
                </div>
            </div>
            <div style="background: white; padding: 15px; border-radius: 8px; border: 1px solid #dee2e6;">
                <strong style="color: #495057; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px;">Investment Budget</strong>
                <div style="color: #212529; font-size: 16px; margin-top: 5px; font-weight: 500; background: #fff3cd; padding: 8px 12px; border-radius: 6px; border-left: 3px solid #ffc107;">
                    💰 {{ $application['investment_budget'] }}
                </div>
            </div>
            <div style="background: white; padding: 15px; border-radius: 8px; border: 1px solid #dee2e6;">
                <strong style="color: #495057; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px;">Warehouse Status</strong>
                <div style="color: #212529; font-size: 16px; margin-top: 5px; font-weight: 500;">
                    @if($application['has_warehouse'] == 'Yes')
                        <span style="background: #d4edda; color: #155724; padding: 8px 12px; border-radius: 6px; border-left: 3px solid #28a745;">✅ {{ $application['has_warehouse'] }}</span>
                    @else
                        <span style="background: #f8d7da; color: #721c24; padding: 8px 12px; border-radius: 6px; border-left: 3px solid #dc3545;">❌ {{ $application['has_warehouse'] }}</span>
                    @endif
                </div>
            </div>
            <div style="background: white; padding: 15px; border-radius: 8px; border: 1px solid #dee2e6;">
                <strong style="color: #495057; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px;">Warehouse Size</strong>
                <div style="color: #212529; font-size: 16px; margin-top: 5px; font-weight: 500; background: #e8f5e8; padding: 8px 12px; border-radius: 6px; border-left: 3px solid #4caf50;">
                    📏 {{ $application['warehouse_size'] }} sq. ft.
                </div>
            </div>
            <div style="background: white; padding: 15px; border-radius: 8px; border: 1px solid #dee2e6;">
                <strong style="color: #495057; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px;">Planning to Start</strong>
                <div style="color: #212529; font-size: 16px; margin-top: 5px; font-weight: 500; background: #fff3e0; padding: 8px 12px; border-radius: 6px; border-left: 3px solid #ff9800;">
                    ⏰ {{ $application['planning_to_start'] }}
                </div>
            </div>
        </div>
    </div>

    <!-- Location Details Section -->
    <div style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); padding: 25px; border-radius: 12px; margin-bottom: 25px; border-left: 5px solid #6f42c1;">
        <h2 style="color: #6f42c1; margin: 0 0 20px 0; font-size: 22px; font-weight: 600; display: flex; align-items: center;">
            📍 <span style="margin-left: 10px;">Location Details</span>
        </h2>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
            <div style="background: white; padding: 15px; border-radius: 8px; border: 1px solid #dee2e6;">
                <strong style="color: #495057; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px;">State</strong>
                <div style="color: #212529; font-size: 16px; margin-top: 5px; font-weight: 500;">{{ $application['state'] }}</div>
            </div>
            <div style="background: white; padding: 15px; border-radius: 8px; border: 1px solid #dee2e6;">
                <strong style="color: #495057; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px;">City/Town</strong>
                <div style="color: #212529; font-size: 16px; margin-top: 5px; font-weight: 500;">{{ $application['city'] }}</div>
            </div>
            <div style="background: white; padding: 15px; border-radius: 8px; border: 1px solid #dee2e6;">
                <strong style="color: #495057; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px;">Pin Code</strong>
                <div style="color: #212529; font-size: 16px; margin-top: 5px; font-weight: 500;">{{ $application['pincode'] }}</div>
            </div>
        </div>
        
        <div style="background: white; padding: 15px; border-radius: 8px; border: 1px solid #dee2e6; margin-top: 15px;">
            <strong style="color: #495057; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px;">Complete Address</strong>
            <div style="color: #212529; font-size: 16px; margin-top: 5px; font-weight: 500; line-height: 1.5;">{{ $application['address'] }}</div>
        </div>
    </div>

    @if(!empty($application['questions_comments']))
    <!-- Questions/Comments Section -->
    <div style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); padding: 25px; border-radius: 12px; margin-bottom: 25px; border-left: 5px solid #fd7e14;">
        <h2 style="color: #fd7e14; margin: 0 0 20px 0; font-size: 22px; font-weight: 600; display: flex; align-items: center;">
            💬 <span style="margin-left: 10px;">Questions/Comments</span>
        </h2>
        <div style="background: white; padding: 20px; border-radius: 8px; border: 1px solid #dee2e6;">
            <p style="color: #212529; font-size: 16px; line-height: 1.6; margin: 0; font-style: italic;">"{{ $application['questions_comments'] }}"</p>
        </div>
    </div>
    @endif

    <!-- Footer Information -->
    <div style="background: linear-gradient(135deg, #343a40 0%, #495057 100%); padding: 20px; border-radius: 12px; margin-top: 30px;">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; color: white;">
            <div>
                <strong style="font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.8;">📅 Submission Details</strong>
                <div style="font-size: 16px; margin-top: 5px; font-weight: 500;">
                    {{ \Carbon\Carbon::parse($application['submitted_at'])->format('F j, Y \a\t g:i A') }}
                </div>
            </div>
            <div>
                <strong style="font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.8;">🌐 IP Address</strong>
                <div style="font-size: 16px; margin-top: 5px; font-weight: 500;">{{ $application['ip_address'] ?? 'N/A' }}</div>
            </div>
        </div>
    </div>

    <!-- Action Call -->
    <div style="background: linear-gradient(135deg, rgba(252, 46, 107, 0.93) 0%, rgba(220, 38, 94, 0.93) 100%); padding: 25px; border-radius: 12px; margin-top: 25px; text-align: center;">
        <h3 style="color: white; margin: 0 0 15px 0; font-size: 20px; font-weight: 600;">📞 Contact Applicant</h3>
        <div style="display: flex; justify-content: center; gap: 30px; flex-wrap: wrap;">
            <div style="background: rgba(255,255,255,0.2); padding: 15px; border-radius: 8px; min-width: 200px;">
                <strong style="color: white; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px;">📧 Email</strong>
                <div style="color: white; font-size: 16px; margin-top: 5px; font-weight: 500;">{{ $application['email'] }}</div>
            </div>
            <div style="background: rgba(255,255,255,0.2); padding: 15px; border-radius: 8px; min-width: 200px;">
                <strong style="color: white; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px;">📱 Phone</strong>
                <div style="color: white; font-size: 16px; margin-top: 5px; font-weight: 500;">{{ $application['mobile_number'] }}</div>
            </div>
        </div>
        <p style="color: rgba(255,255,255,0.9); margin: 20px 0 0 0; font-size: 16px; font-style: italic;">
            Please review this application and contact the applicant as soon as possible.
        </p>
    </div>

</div>
