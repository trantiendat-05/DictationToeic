package com.toeicdictation.config;

import org.springframework.boot.context.properties.ConfigurationProperties;
import org.springframework.stereotype.Component;

import java.util.LinkedHashMap;
import java.util.Map;

@Component
@ConfigurationProperties(prefix = "app.policy")
public class PolicyConfig {
    private String siteName = "TOEIC Dictation";
    private String version = "2026-11-29";
    private String updatedDate = "29/11/2026";
    private String operatorName = "[Tên cá nhân / Đơn vị vận hành website TOEIC Dictation]";
    private String contactEmail = "[email-lien-he@ten-mien-cua-ban.com]";
    private String operatorAddress = "[Địa chỉ liên hệ chính thức (tùy chọn bổ sung)]";

    public String getSiteName() { return siteName; }
    public void setSiteName(String siteName) { this.siteName = siteName; }
    public String getVersion() { return version; }
    public void setVersion(String version) { this.version = version; }
    public String getUpdatedDate() { return updatedDate; }
    public void setUpdatedDate(String updatedDate) { this.updatedDate = updatedDate; }
    public String getOperatorName() { return operatorName; }
    public void setOperatorName(String operatorName) { this.operatorName = operatorName; }
    public String getContactEmail() { return contactEmail; }
    public void setContactEmail(String contactEmail) { this.contactEmail = contactEmail; }
    public String getOperatorAddress() { return operatorAddress; }
    public void setOperatorAddress(String operatorAddress) { this.operatorAddress = operatorAddress; }

    public Map<String, Object> toMap() {
        Map<String, Object> map = new LinkedHashMap<>();
        map.put("site_name", siteName);
        map.put("policy_version", version);
        map.put("updated_date_display", updatedDate);
        map.put("operator_name", operatorName);
        map.put("contact_email", contactEmail);
        map.put("operator_address", operatorAddress);
        Map<String, String> urls = new LinkedHashMap<>();
        urls.put("terms", "/dieu-khoan-su-dung");
        urls.put("privacy", "/chinh-sach-quyen-rieng-tu");
        urls.put("rewards", "/chinh-sach-diem-thuong");
        urls.put("contact", "/lien-he");
        map.put("urls", urls);
        return map;
    }
}
